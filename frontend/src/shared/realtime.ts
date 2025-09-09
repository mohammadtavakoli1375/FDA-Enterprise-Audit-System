import { apiRequest } from './http/axiosClient';

interface NotificationItem {
  id: string;
  type: string;
  title: string;
  message: string;
  data?: any;
  created_at: string;
}

interface RealtimeConfig {
  onMessage?: (data: NotificationItem) => void;
  onError?: (error: any) => void;
  onConnect?: () => void;
  onDisconnect?: () => void;
  onAuthError?: () => void;
}

class RealtimeManager {
  private eventSource: EventSource | null = null;
  private pollingInterval: NodeJS.Timeout | null = null;
  private config: RealtimeConfig = {};
  private isConnected = false;
  private reconnectAttempts = 0;
  private maxReconnectAttempts = 5;
  private lastSince: string | null = null;
  private useSSE = false;
  private retryTimeout: NodeJS.Timeout | null = null;

  constructor(config: RealtimeConfig = {}) {
    this.config = config;
    
    // Check if SSE is enabled
    this.useSSE = import.meta.env.VITE_ENABLE_SSE === 'true';
    
    console.log(`🔄 Realtime Manager initialized with ${this.useSSE ? 'SSE' : 'Polling'} mode`);
  }

  start() {
    if (this.useSSE) {
      this.startSSE();
    } else {
      this.startPolling();
    }
  }

  stop() {
    this.cleanup();
  }

  private cleanup() {
    if (this.eventSource) {
      this.eventSource.close();
      this.eventSource = null;
    }
    
    if (this.pollingInterval) {
      clearInterval(this.pollingInterval);
      this.pollingInterval = null;
    }
    
    if (this.retryTimeout) {
      clearTimeout(this.retryTimeout);
      this.retryTimeout = null;
    }
    
    this.isConnected = false;
  }

  private async startSSE() {
    // SSE functionality has been disabled
    console.log('ℹ️ SSE disabled - falling back to polling mode');
    this.isConnected = false;
    this.config.onDisconnect?.();
    return;
        
        if (this.reconnectAttempts < this.maxReconnectAttempts) {
          this.scheduleReconnect();
        } else {
          console.log('🔄 Max reconnect attempts reached, switching to polling');
          this.switchToPolling();
        }
      };

    } catch (error) {
      console.error('Failed to start SSE:', error);
      this.switchToPolling();
    }
  }

  private async handleAuthError() {
    try {
      // Attempt token refresh
      await apiRequest.post('/api/auth/refresh.php');
      
      // Close current connection and reconnect
      if (this.eventSource) {
        this.eventSource.close();
        this.eventSource = null;
      }
      
      // Reconnect with new token
      setTimeout(() => this.startSSE(), 1000);
      
    } catch (error) {
      console.error('Token refresh failed:', error);
      this.config.onAuthError?.();
      this.switchToPolling();
    }
  }

  private scheduleReconnect() {
    const retryMs = parseInt(import.meta.env.SSE_RETRY_MS || '3000');
    const backoffMs = retryMs * Math.pow(2, this.reconnectAttempts);
    
    console.log(`🔄 Reconnecting SSE in ${backoffMs}ms (attempt ${this.reconnectAttempts + 1})`);
    
    this.retryTimeout = setTimeout(() => {
      this.reconnectAttempts++;
      this.startSSE();
    }, backoffMs);
  }

  private switchToPolling() {
    console.log('🔄 Switching to polling mode');
    this.useSSE = false;
    this.cleanup();
    this.startPolling();
  }

  private async startPolling() {
    console.log('📡 Starting polling mode');
    
    const pollInterval = 15000; // 15 seconds
    
    const poll = async () => {
      try {
        const url = `/api/v2/citizen/notifications/poll.php${this.lastSince ? `?since=${this.lastSince}` : ''}`;
        const response = await apiRequest.get(url);
        
        if (response.data.ok) {
          const items = response.data.items || [];
          
          items.forEach((item: NotificationItem) => {
            this.config.onMessage?.(item);
          });
          
          if (response.data.next_since) {
            this.lastSince = response.data.next_since;
          }
          
          if (!this.isConnected) {
            this.isConnected = true;
            this.config.onConnect?.();
          }
        }
      } catch (error: any) {
        if (error.response?.status === 401) {
          // Try refresh once
          try {
            await apiRequest.post('/api/auth/refresh.php');
            // Retry the poll
            return poll();
          } catch (refreshError) {
            console.error('Polling auth failed:', refreshError);
            this.config.onAuthError?.();
          }
        } else {
          console.error('Polling error:', error);
          this.config.onError?.(error);
        }
      }
    };
    
    // Initial poll
    await poll();
    
    // Set up interval
    this.pollingInterval = setInterval(poll, pollInterval);
  }

  getConnectionStatus() {
    return {
      isConnected: this.isConnected,
      mode: this.useSSE ? 'SSE' : 'Polling',
      reconnectAttempts: this.reconnectAttempts
    };
  }
}

export default RealtimeManager;
export type { NotificationItem, RealtimeConfig };