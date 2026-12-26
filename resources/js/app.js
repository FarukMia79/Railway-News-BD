import './bootstrap';

import { createApp } from "vue";
import App from "./App.vue";
import router from "./router";

import * as transliteration from 'transliteration';
window.transliterate = transliteration.transliterate;

// --- axios & App Storage ---
import axios from 'axios';
window.axios = axios;
import AppStorage from './Helpers/AppStorage';

// globally set token using Interceptors
axios.interceptors.request.use(function (config) {
  const token = AppStorage.getToken();
  
  config.headers['Accept'] = 'application/json'; 
  
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
}, function (error) {
  return Promise.reject(error);
});

// import notification class
import Notification from '@/Helpers/Notification';
window.Notification = Notification;

// --- sweetalert2 ---
import Swal from 'sweetalert2';
window.Swal = Swal;
const Toast = Swal.mixin({
  toast: true,
  position: "top-end",
  showConfirmButton: false,
  timer: 3000,
  timerProgressBar: true,
  didOpen: (toast) => {
    toast.onmouseenter = Swal.stopTimer;
    toast.onmouseleave = Swal.resumeTimer;
  },
});
window.Toast = Toast;

// --- Swiper Global CSS ---
import 'swiper/css';
import 'swiper/css/pagination';
import 'swiper/css/navigation';

// --- Swiper Global Components ---
import { Swiper, SwiperSlide } from 'swiper/vue';

// auto logout when the token expired / was revoked
axios.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status;
    const url = error.config?.url || '';
    if (status === 401 && !url.includes('/admin/login') && AppStorage.getToken()) {
      AppStorage.clear();
      window.location.href = '/admin/login';
    } else if (status === 403) {
      window.Notification?.error('এই কাজটি করার অনুমতি আপনার নেই।');
    }
    return Promise.reject(error);
  }
);

// site settings + theme colors (name, logo, colors, menu ...)
import { initSite } from './Helpers/Site';
initSite();


const app = createApp(App);

// Component গ্লোবালি রেজিস্টার করা 
app.component('Swiper', Swiper);
app.component('SwiperSlide', SwiperSlide);

app.use(router);

router.afterEach((to) => {
    if (!to.path.startsWith('/admin')) {
        window.axios.post('/api/public/visit').catch(() => {});
    }
});

app.mount('#app');