import React, { useState, useEffect } from 'react';
import { X, Bell, AlertCircle, CheckCircle, Info } from 'lucide-react';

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

interface NotificationToastProps {
  notification: Notification;
  onClose: (id: string) => void;
  autoClose?: boolean;
  duration?: number;
}

const NotificationToast: React.FC<NotificationToastProps> = ({
  notification,
  onClose,
  autoClose = true,
  duration = 5000
}) => {
  const [isVisible, setIsVisible] = useState(true);
  const [isClosing, setIsClosing] = useState(false);

  useEffect(() => {
    if (autoClose) {
      const timer = setTimeout(() => {
        handleClose();
      }, duration);

      return () => clearTimeout(timer);
    }
  }, [autoClose, duration]);

  const handleClose = () => {
    setIsClosing(true);
    setTimeout(() => {
      setIsVisible(false);
      onClose(notification.id);
    }, 300);
  };

  const getIcon = () => {
    switch (notification.type) {
      case 'complaint_created':
        return <AlertCircle className="w-5 h-5 text-orange-500" />;
      case 'complaint_updated':
        return <Info className="w-5 h-5 text-blue-500" />;
      case 'complaint_status_changed':
        return <CheckCircle className="w-5 h-5 text-green-500" />;
      default:
        return <Bell className="w-5 h-5 text-gray-500" />;
    }
  };

  const getBackgroundColor = () => {
    switch (notification.type) {
      case 'complaint_created':
        return 'bg-orange-50 border-orange-200';
      case 'complaint_updated':
        return 'bg-blue-50 border-blue-200';
      case 'complaint_status_changed':
        return 'bg-green-50 border-green-200';
      default:
        return 'bg-gray-50 border-gray-200';
    }
  };

  if (!isVisible) return null;

  return (
    <div
      className={`
        fixed top-4 right-4 z-50 max-w-sm w-full
        transform transition-all duration-300 ease-in-out
        ${isClosing ? 'translate-x-full opacity-0' : 'translate-x-0 opacity-100'}
      `}
    >
      <div className={`
        rounded-lg border shadow-lg p-4
        ${getBackgroundColor()}
      `}>
        <div className="flex items-start">
          <div className="flex-shrink-0">
            {getIcon()}
          </div>
          
          <div className="mr-3 flex-1">
            <h4 className="text-sm font-semibold text-gray-900 mb-1">
              {notification.title}
            </h4>
            
            <p className="text-sm text-gray-700 mb-2">
              {notification.message}
            </p>
            
            {notification.data?.tracking_code && (
              <div className="text-xs text-gray-600">
                <span className="font-medium">کد رهگیری:</span> {notification.data.tracking_code}
              </div>
            )}
            
            <div className="text-xs text-gray-500 mt-1">
              {new Date(notification.created_at).toLocaleString('fa-IR')}
            </div>
          </div>
          
          <button
            onClick={handleClose}
            className="flex-shrink-0 text-gray-400 hover:text-gray-600 transition-colors"
          >
            <X className="w-4 h-4" />
          </button>
        </div>
      </div>
    </div>
  );
};

export default NotificationToast;