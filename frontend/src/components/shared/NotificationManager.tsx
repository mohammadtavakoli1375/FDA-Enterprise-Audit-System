import React, { useState, useEffect, useRef } from 'react';
import NotificationToast from './NotificationToast';
import { useAuthStore } from '@/store/authStore';

interface Notification {
  id: string;
  type: string;
  title: string;
  message: string;
  data?: {
    complaint_id?: string;
    tracking_code?: string;
    status?: string;
    action?: string;
  };
  created_at: string;
}

const NotificationManager: React.FC = () => {
  const [notifications, setNotifications] = useState<Notification[]>([]);
  const [isConnected, setIsConnected] = useState(false);
  const eventSourceRef = useRef<EventSource | null>(null);
  const { user, token } = useAuthStore();
  const reconnectTimeoutRef = useRef<NodeJS.Timeout | null>(null);
  const reconnectAttempts = useRef(0);
  const maxReconnectAttempts = 10; // افزایش تعداد تلاش‌ها

  // Only show notifications for admin and inspector roles
  const shouldShowNotifications = user && ['admin', 'inspector'].includes(user.role);

  useEffect(() => {
    if (shouldShowNotifications) {
      connectToSSE();
    }

    return () => {
      disconnectSSE();
    };
  }, [shouldShowNotifications]); // حذف وابستگی به token چون از cookie استفاده می‌کنیم

  const connectToSSE = () => {
    // SSE has been disabled - using placeholder
    console.log('ℹ️ SSE functionality disabled - notifications will use polling fallback');
    setIsConnected(false);
    return;
      
      eventSource.addEventListener('auth_refreshed', (event) => {
        console.log('🔐 SSE token auto-refreshed');
        // توکن به‌طور خودکار تجدید شد، نیازی به کار خاصی نیست
      });
      
      eventSource.addEventListener('auth_error', (event) => {
        console.error('🔐 SSE Authentication failed:', event.data);
        try {
          const errorData = JSON.parse(event.data);
          console.error('Auth error details:', errorData);
          // متوقف کردن reconnect در صورت خطای احراز هویت
          reconnectAttempts.current = maxReconnectAttempts;
          setIsConnected(false);
        } catch (e) {
          console.error('Error parsing auth_error:', e);
        }
      });

      eventSource.onerror = (error) => {
        console.error('❌ SSE connection error:', error);
        console.log('📊 Connection readyState:', eventSource.readyState);
        console.log('🔍 Expected MIME type: text/event-stream');
        setIsConnected(false);
        
        if (eventSource.readyState === EventSource.CLOSED) {
          handleReconnect();
        }
      };

      eventSourceRef.current = eventSource;
    } catch (error) {
      console.error('Failed to create SSE connection:', error);
      handleReconnect();
    }
  };

  const disconnectSSE = () => {
    if (eventSourceRef.current) {
      eventSourceRef.current.close();
      eventSourceRef.current = null;
    }
    
    if (reconnectTimeoutRef.current) {
      clearTimeout(reconnectTimeoutRef.current);
      reconnectTimeoutRef.current = null;
    }
    
    setIsConnected(false);
  };

  const handleReconnect = () => {
    if (reconnectAttempts.current >= maxReconnectAttempts) {
      console.log('🚫 Max reconnection attempts reached:', maxReconnectAttempts);
      return;
    }

    // تاخیر افزایشی-نمایی: 1s, 2s, 4s, 8s... تا حداکثر 60s
    const delay = Math.min(1000 * Math.pow(2, reconnectAttempts.current), 60000);
    reconnectAttempts.current++;

    console.log(`🔄 Attempting to reconnect in ${delay}ms (attempt ${reconnectAttempts.current}/${maxReconnectAttempts})`);
    
    reconnectTimeoutRef.current = setTimeout(() => {
      disconnectSSE();
      connectToSSE();
    }, delay);
  };

  const handleSSEMessage = (data: any) => {
    switch (data.type) {
      case 'notification':
        addNotification(data.notification);
        break;
      case 'connected':
        setIsConnected(true);
        break;
      default:
        console.log('Unknown SSE message type:', data.type);
    }
  };

  const addNotification = (notification: Notification) => {
    // Only show complaint-related notifications for admin/inspector
    if (notification.type.startsWith('complaint_')) {
      setNotifications(prev => {
        // Avoid duplicates
        if (prev.some(n => n.id === notification.id)) {
          return prev;
        }
        return [notification, ...prev].slice(0, 5); // Keep only last 5 notifications
      });
    }
  };

  const removeNotification = (id: string) => {
    setNotifications(prev => prev.filter(n => n.id !== id));
  };

  // Don't render anything if user is not admin or inspector
  if (!shouldShowNotifications) {
    return null;
  }

  return (
    <>
      {/* Connection status indicator (for debugging) */}
      {process.env.NODE_ENV === 'development' && (
        <div className="fixed bottom-4 left-4 z-40">
          <div className={`
            px-2 py-1 rounded text-xs font-medium
            ${isConnected ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}
          `}>
            SSE: {isConnected ? 'متصل' : 'قطع'}
          </div>
        </div>
      )}

      {/* Notification toasts */}
      <div className="fixed top-0 right-0 z-50 p-4 space-y-2">
        {notifications.map((notification) => (
          <NotificationToast
            key={notification.id}
            notification={notification}
            onClose={removeNotification}
            autoClose={true}
            duration={8000}
          />
        ))}
      </div>
    </>
  );
};

export default NotificationManager;