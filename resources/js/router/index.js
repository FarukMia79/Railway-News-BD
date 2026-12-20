import { createRouter, createWebHistory } from "vue-router";
import userRouter from '../router/user';
import adminRouter from '../router/admin';
import AppStorage from '../Helpers/AppStorage'; 

const routes = [...userRouter, ...adminRouter];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

// Navigation Guard
router.beforeEach((to, from, next) => {
    const isAuthenticated = !!AppStorage.getToken(); 

    // 1. Require authentication (requiresAuth)
    if (to.matched.some(record => record.meta.requiresAuth)) {
        if (!isAuthenticated) {
            // if not authenticated, redirect to login
            next({ name: 'adminLogin' });
        } else {
            // role based access: meta.roles = ['admin', ...]
            const roles = [...to.matched].reverse().map(r => r.meta.roles).find(Boolean);
            const user = AppStorage.getUser();
            if (roles && user && !roles.includes(user.role)) {
                window.Notification?.error('এই পেজটি দেখার অনুমতি আপনার নেই।');
                next({ name: 'adminDashboard' });
            } else {
                next(); // if authenticated, allow access
            }
        }
    } 
    // 2. if route is for guests only (e.g., Login Page)
    else if (to.matched.some(record => record.meta.guest)) {
        if (isAuthenticated) {
            // if already logged in, redirect to dashboard
            next({ name: 'adminDashboard' });
        } else {
            next(); // if not logged in, allow access to login page
        }
    } 
    // 3. Public route - allow access
    else {
        next();
    }
});


export default router;