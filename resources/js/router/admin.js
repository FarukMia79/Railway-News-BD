import AdminLayout from '../layouts/AdminLayout.vue';

// role based access (checked in router/index.js). Routes without roles are open to every logged in user.
const ADMIN = { roles: ['admin'] };
const STAFF = { roles: ['admin', 'editor'] };

export default [
    {
        path: '/admin',
        component: AdminLayout,
        meta: { requiresAuth: true },
        children: [
            { path: '', name: 'adminDashboard', component: () => import('../backEnd/AdminDashboard.vue') },
            { path: 'profile', name: 'adminProfile', component: () => import('../backEnd/page/profile/ProfileIndex.vue') },

            { path: 'news', name: 'adminNews', component: () => import('../backEnd/page/newsManagement/NewsManagement.vue') },
            { path: 'news/create', name: 'adminCreateNews', component: () => import('../backEnd/page/newsManagement/NewsCreate.vue') },
            { path: 'news/:id/edit', name: 'adminEditNews', meta: STAFF, component: () => import('../backEnd/page/newsManagement/NewsEdit.vue') },
            { path: 'news/:id/show', name: 'adminShowNews', component: () => import('../backEnd/page/newsManagement/NewsShow.vue') },

            { path: 'categories', name: 'adminCategories', meta: ADMIN, component: () => import('../backEnd/page/category/IndexCategory.vue') },
            { path: 'categories/create', name: 'adminCreateCategory', meta: ADMIN, component: () => import('../backEnd/page/category/CreateCategory.vue') },
            { path: 'categories/:id/edit', name: 'adminEditCategory', meta: ADMIN, component: () => import('../backEnd/page/category/EditCategory.vue') },
            { path: 'sub-categories', name: 'adminSubCategories', meta: ADMIN, component: () => import('../backEnd/page/subCategory/SubCategoryIndex.vue') },
            { path: 'sub-categories/create', name: 'adminCreateSubCategory', meta: ADMIN, component: () => import('../backEnd/page/subCategory/SubCategoryCreate.vue') },
            { path: 'sub-categories/:id/edit', name: 'adminEditSubCategory', meta: ADMIN, component: () => import('../backEnd/page/subCategory/SubCategoryEdit.vue') },
            { path: 'divisions', name: 'adminDivisions', meta: ADMIN, component: () => import('../backEnd/page/division/DivisionIndex.vue') },
            { path: 'divisions/create', name: 'adminCreateDivision', meta: ADMIN, component: () => import('../backEnd/page/division/DivisonCreate.vue') },
            { path: 'divisions/:id/edit', name: 'adminEditDivision', meta: ADMIN, component: () => import('../backEnd/page/division/DivisionEdit.vue') },
            { path: 'tags', name: 'adminTags', meta: STAFF, component: () => import('../backEnd/page/tags/TagsIndex.vue') },

            { path: 'photo-gallery', name: 'adminPhotoGallery', meta: STAFF, component: () => import('../backEnd/page/gallery/photoGallery/PhotoGalleryIndex.vue') },
            { path: 'photo-gallery/upload', name: 'adminPhotoUpload', meta: STAFF, component: () => import('../backEnd/page/gallery/photoGallery/PhotoUpload.vue') },
            { path: 'video-gallery/create', name: 'adminVideoCreate', meta: STAFF, component: () => import('../backEnd/page/gallery/videoGallery/VideoCreate.vue') },
            { path: 'video-gallery/index', name: 'adminVideoGalleryIndex', meta: STAFF, component: () => import('../backEnd/page/gallery/videoGallery/VideoIndex.vue') },
            { path: 'video-gallery/edit/:id', name: 'adminVideoEdit', meta: STAFF, component: () => import('../backEnd/page/gallery/videoGallery/VideoEdit.vue') },

            { path: 'comments', name: 'adminComments', meta: STAFF, component: () => import('../backEnd/page/comments/CommentIndex.vue') },
            { path: 'messages', name: 'adminMessages', meta: STAFF, component: () => import('../backEnd/page/messages/MessageIndex.vue') },
            { path: 'messages/:id/show', name: 'adminShowMessage', meta: STAFF, component: () => import('../backEnd/page/messages/MessageShow.vue') },

            { path: 'advertisements', name: 'adminAdvertisements', meta: ADMIN, component: () => import('../backEnd/page/ads/AdIndex.vue') },
            { path: 'advertisements/create', name: 'adminCreateAdvertisement', meta: ADMIN, component: () => import('../backEnd/page/ads/AdCreate.vue') },
            { path: 'advertisements/:id/edit', name: 'adminEditAdvertisement', meta: ADMIN, component: () => import('../backEnd/page/ads/AdEdit.vue') },
            { path: 'polls', name: 'adminPolls', meta: STAFF, component: () => import('../backEnd/page/poll/PollIndex.vue') },
            { path: 'polls/create', name: 'adminCreatePoll', meta: STAFF, component: () => import('../backEnd/page/poll/PollCreate.vue') },
            { path: 'polls/:id/edit', name: 'adminEditPoll', meta: STAFF, component: () => import('../backEnd/page/poll/PollEdit.vue') },

            { path: 'users', name: 'adminUsers', meta: ADMIN, component: () => import('../backEnd/page/user/UserIndex.vue') },
            { path: 'users/:id/edit', name: 'adminEditUser', meta: ADMIN, component: () => import('../backEnd/page/user/UserEdit.vue') },
            { path: 'users/create', name: 'adminCreateUser', meta: ADMIN, component: () => import('../backEnd/page/user/UserCreate.vue') },
            { path: 'users/:id/reset-password', name: 'adminResetPassword', meta: ADMIN, component: () => import('../backEnd/auth/UserPasswordReset.vue') },

            { path: 'settings', name: 'adminSettings', meta: ADMIN, component: () => import('../backEnd/page/setting/generalSettings/SettingsIndex.vue') },
            { path: 'settings/theme', name: 'adminThemeSettings', meta: ADMIN, component: () => import('../backEnd/page/setting/themeSettings/ThemeSettings.vue') },
            { path: 'settings/seo', name: 'adminSeoSettings', meta: ADMIN, component: () => import('../backEnd/page/setting/seoSettings/SeoSettings.vue') },
        ]
    },

    {
        path: '/admin/login',
        name: 'adminLogin',
        meta: { guest: true },
        component: () => import('../backEnd/auth/AdminLogin.vue'),
    }
]
