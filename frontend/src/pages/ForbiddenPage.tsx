import React from 'react';
import { Link } from 'react-router-dom';
import { useAuthStore } from '../store/authStore';

const ForbiddenPage: React.FC = () => {
  const { user } = useAuthStore();

  return (
    <div className="min-h-screen bg-gray-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
      <div className="sm:mx-auto sm:w-full sm:max-w-md">
        <div className="text-center">
          <div className="text-6xl mb-4">🚫</div>
          <h2 className="text-3xl font-bold text-gray-900 mb-2">
            403
          </h2>
          <h3 className="text-xl font-semibold text-gray-700 mb-4">
            دسترسی مجاز نیست
          </h3>
          <p className="text-gray-600 mb-8">
            شما مجوز دسترسی به این صفحه را ندارید.
            {user && (
              <span className="block mt-2">
                نقش فعلی شما: <strong>{user.role}</strong>
              </span>
            )}
          </p>
          
          <div className="space-y-4">
            {user?.role === 'citizen' && (
              <div>
                <Link
                  to="/citizen/complaints/new"
                  className="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                  بازگشت به پنل شهروند
                </Link>
              </div>
            )}
            
            {user?.role === 'admin' && (
              <div>
                <Link
                  to="/dashboard"
                  className="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                  بازگشت به داشبورد
                </Link>
              </div>
            )}
            
            {user?.role === 'inspector' && (
              <div>
                <Link
                  to="/inspections"
                  className="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                  بازگشت به پنل بازرس
                </Link>
              </div>
            )}
            
            <div>
              <Link
                to="/"
                className="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
              >
                بازگشت به صفحه اصلی
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default ForbiddenPage;