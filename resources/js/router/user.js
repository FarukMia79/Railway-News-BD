import UserLayout from '../layouts/UserLayout.vue';
import index from '../frontEnd/index.vue';
import NewsDetails from '../frontEnd/page/NewsDetails.vue';
import NewsCategory from '../frontEnd/page/NewsCategory.vue';



export default [
    {
        path: '/',
        component: UserLayout,
        children: [
            { path: '', name: 'home', meta: { fullWidth: true }, component: index },
            { path: 'news/:slug', name: 'newsDetails', component: NewsDetails },
            { path: 'category/:slug', name: 'newsCategory', component: NewsCategory },
            { path: 'division/:slug', name: 'newsDivision', component: NewsCategory },
            { path: 'search', name: 'newsSearch', component: NewsCategory },
        ]
    }
]
