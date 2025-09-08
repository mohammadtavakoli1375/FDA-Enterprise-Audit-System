#!/bin/bash

# FDA System Deployment Script
# Zero-downtime Blue-Green Deployment

set -e  # Exit on any error

# Configuration
APP_NAME="fda-system"
DEPLOY_USER="deploy"
PROD_SERVER="fda-system.ir"
STAGING_SERVER="staging.fda-system.ir"
BACKUP_DIR="/var/backups/fda"
APP_DIR="/var/www/fda"
BLUE_DIR="${APP_DIR}/blue"
GREEN_DIR="${APP_DIR}/green"
CURRENT_LINK="${APP_DIR}/current"
NGINX_CONFIG="/etc/nginx/sites-available/fda"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Logging function
log() {
    echo -e "${BLUE}[$(date +'%Y-%m-%d %H:%M:%S')]${NC} $1"
}

error() {
    echo -e "${RED}[ERROR]${NC} $1" >&2
}

success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

# Check if running as deploy user
check_user() {
    if [ "$(whoami)" != "$DEPLOY_USER" ]; then
        error "This script must be run as $DEPLOY_USER user"
        exit 1
    fi
}

# Create backup
create_backup() {
    log "Creating backup..."
    
    BACKUP_NAME="fda_backup_$(date +%Y%m%d_%H%M%S)"
    BACKUP_PATH="$BACKUP_DIR/$BACKUP_NAME"
    
    mkdir -p "$BACKUP_DIR"
    
    if [ -L "$CURRENT_LINK" ]; then
        CURRENT_DIR=$(readlink "$CURRENT_LINK")
        tar -czf "$BACKUP_PATH.tar.gz" -C "$(dirname "$CURRENT_DIR")" "$(basename "$CURRENT_DIR")"
        success "Backup created: $BACKUP_PATH.tar.gz"
    else
        warning "No current deployment found, skipping backup"
    fi
}

# Determine target directory (Blue/Green)
get_target_dir() {
    if [ -L "$CURRENT_LINK" ]; then
        CURRENT_DIR=$(readlink "$CURRENT_LINK")
        if [[ "$CURRENT_DIR" == *"blue"* ]]; then
            echo "$GREEN_DIR"
        else
            echo "$BLUE_DIR"
        fi
    else
        echo "$BLUE_DIR"
    fi
}

# Deploy application
deploy_app() {
    local TARGET_DIR=$1
    
    log "Deploying to $TARGET_DIR..."
    
    # Create target directory
    mkdir -p "$TARGET_DIR"
    
    # Extract deployment package
    if [ -f "deployment.tar.gz" ]; then
        tar -xzf deployment.tar.gz -C "$TARGET_DIR"
    else
        error "Deployment package not found"
        exit 1
    fi
    
    # Set permissions
    chown -R www-data:www-data "$TARGET_DIR"
    chmod -R 755 "$TARGET_DIR"
    chmod -R 777 "$TARGET_DIR/database"
    chmod -R 777 "$TARGET_DIR/backend/logs"
    chmod -R 777 "$TARGET_DIR/uploads"
    
    # Install PHP dependencies
    cd "$TARGET_DIR"
    composer install --no-dev --optimize-autoloader
    
    # Install frontend dependencies and build
    cd "$TARGET_DIR/frontend"
    npm ci --production
    npm run build
    
    success "Application deployed to $TARGET_DIR"
}

# Run database migrations
run_migrations() {
    local TARGET_DIR=$1
    
    log "Running database migrations..."
    
    cd "$TARGET_DIR"
    
    # Run PHP migrations if they exist
    if [ -f "scripts/migrate.php" ]; then
        php scripts/migrate.php
    fi
    
    success "Database migrations completed"
}

# Health check
health_check() {
    local TARGET_DIR=$1
    local PORT=$2
    
    log "Running health check on port $PORT..."
    
    # Start PHP server on specific port for testing
    cd "$TARGET_DIR"
    php -S localhost:$PORT > /dev/null 2>&1 &
    PHP_PID=$!
    
    sleep 5
    
    # Test health endpoint
    if curl -f "http://localhost:$PORT/api/health.php" > /dev/null 2>&1; then
        success "Health check passed"
        kill $PHP_PID
        return 0
    else
        error "Health check failed"
        kill $PHP_PID
        return 1
    fi
}

# Switch traffic (update symlink)
switch_traffic() {
    local TARGET_DIR=$1
    
    log "Switching traffic to $TARGET_DIR..."
    
    # Update symlink atomically
    ln -sfn "$TARGET_DIR" "$CURRENT_LINK.tmp"
    mv "$CURRENT_LINK.tmp" "$CURRENT_LINK"
    
    # Reload nginx
    sudo systemctl reload nginx
    
    success "Traffic switched to $TARGET_DIR"
}

# Rollback function
rollback() {
    log "Initiating rollback..."
    
    # Find previous deployment
    if [ -L "$CURRENT_LINK" ]; then
        CURRENT_DIR=$(readlink "$CURRENT_LINK")
        if [[ "$CURRENT_DIR" == *"blue"* ]]; then
            ROLLBACK_DIR="$GREEN_DIR"
        else
            ROLLBACK_DIR="$BLUE_DIR"
        fi
        
        if [ -d "$ROLLBACK_DIR" ]; then
            switch_traffic "$ROLLBACK_DIR"
            success "Rollback completed"
        else
            error "No previous deployment found for rollback"
            exit 1
        fi
    else
        error "No current deployment found"
        exit 1
    fi
}

# Cleanup old deployments
cleanup() {
    log "Cleaning up old deployments..."
    
    # Keep last 5 backups
    cd "$BACKUP_DIR"
    ls -t fda_backup_*.tar.gz | tail -n +6 | xargs -r rm -f
    
    success "Cleanup completed"
}

# Send notification
send_notification() {
    local STATUS=$1
    local MESSAGE=$2
    
    log "Sending notification: $MESSAGE"
    
    # Send to Slack (if webhook configured)
    if [ -n "$SLACK_WEBHOOK" ]; then
        curl -X POST -H 'Content-type: application/json' \
            --data "{\"text\":\"FDA System Deployment: $MESSAGE\"}" \
            "$SLACK_WEBHOOK"
    fi
    
    # Send email (if configured)
    if [ -n "$NOTIFICATION_EMAIL" ]; then
        echo "$MESSAGE" | mail -s "FDA System Deployment $STATUS" "$NOTIFICATION_EMAIL"
    fi
}

# Main deployment function
main() {
    local ENVIRONMENT=${1:-production}
    
    log "Starting deployment to $ENVIRONMENT environment..."
    
    # Pre-deployment checks
    check_user
    
    # Create backup
    create_backup
    
    # Determine target directory
    TARGET_DIR=$(get_target_dir)
    
    log "Target deployment directory: $TARGET_DIR"
    
    # Deploy application
    if ! deploy_app "$TARGET_DIR"; then
        error "Deployment failed"
        send_notification "FAILED" "Deployment to $ENVIRONMENT failed during app deployment"
        exit 1
    fi
    
    # Run migrations
    if ! run_migrations "$TARGET_DIR"; then
        error "Migration failed"
        send_notification "FAILED" "Deployment to $ENVIRONMENT failed during migrations"
        exit 1
    fi
    
    # Health check
    if ! health_check "$TARGET_DIR" 8001; then
        error "Health check failed"
        send_notification "FAILED" "Deployment to $ENVIRONMENT failed health check"
        exit 1
    fi
    
    # Switch traffic
    if ! switch_traffic "$TARGET_DIR"; then
        error "Traffic switch failed"
        rollback
        send_notification "FAILED" "Deployment to $ENVIRONMENT failed during traffic switch, rollback initiated"
        exit 1
    fi
    
    # Final health check
    sleep 10
    if ! curl -f "http://localhost/api/health.php" > /dev/null 2>&1; then
        error "Post-deployment health check failed"
        rollback
        send_notification "FAILED" "Deployment to $ENVIRONMENT failed post-deployment health check, rollback initiated"
        exit 1
    fi
    
    # Cleanup
    cleanup
    
    success "Deployment to $ENVIRONMENT completed successfully!"
    send_notification "SUCCESS" "Deployment to $ENVIRONMENT completed successfully"
}

# Handle script arguments
case "${1:-}" in
    "production"|"staging")
        main "$1"
        ;;
    "rollback")
        rollback
        ;;
    "health")
        health_check "$(readlink $CURRENT_LINK)" 8000
        ;;
    "cleanup")
        cleanup
        ;;
    *)
        echo "Usage: $0 {production|staging|rollback|health|cleanup}"
        echo ""
        echo "Commands:"
        echo "  production  - Deploy to production environment"
        echo "  staging     - Deploy to staging environment"
        echo "  rollback    - Rollback to previous deployment"
        echo "  health      - Run health check on current deployment"
        echo "  cleanup     - Clean up old backups"
        exit 1
        ;;
esac