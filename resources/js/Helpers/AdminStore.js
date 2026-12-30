// Shared admin state: logged in user + notification counters (sidebar badges + top bar bell)
import { reactive } from 'vue';
import AppStorage from './AppStorage';

export const admin = reactive({
    user: AppStorage.getUser(),
    pendingComments: 0,
    unreadMessages: 0,
    items: [],
});

export function setUser(user) {
    admin.user = user;
    AppStorage.storeUser(user);
}

export async function refreshUser() {
    try {
        const { data } = await window.axios.get('/api/profile');
        if (data?.user) {
            setUser(data.user);
        }
    } catch (e) {
        /* ignore - keep cached user if request fails */
    }
}

export function can(...roles) {
    return !!admin.user && roles.includes(admin.user.role);
}

let timer = null;

export async function refreshNotifications() {
    if (!can('admin', 'editor')) return;
    try {
        const { data } = await window.axios.get('/api/dashboard/notifications');
        admin.pendingComments = data.pending_comments;
        admin.unreadMessages = data.unread_messages;
        admin.items = data.items;
    } catch (e) {
        /* ignore - the bell is not critical */
    }
}

export function startNotificationPolling() {
    refreshNotifications();
    stopNotificationPolling();
    timer = setInterval(refreshNotifications, 60000);
}

export function stopNotificationPolling() {
    if (timer) clearInterval(timer);
    timer = null;
}
