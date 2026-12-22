// Router link helpers for the public website
export const newsLink = (n) => ({ name: 'newsDetails', params: { slug: n.slug || String(n.id) } });
export const categoryLink = (c) => ({ name: 'newsCategory', params: { slug: c.slug || String(c.id) } });
export const divisionLink = (d) => ({ name: 'newsDivision', params: { slug: d.slug || String(d.id) } });
