# Module 2 – Event management (React)

Self-contained folder: pages, components, API calls and CSS of Module 2.
It uses only `react` and `react-router-dom` (works with React 18/19 and
react-router 6/7), and no Tailwind, so it fits whichever frontend setup the
team keeps (the Module 1 and Module 3 branches each created one).

| Path | Page | Role |
|---|---|---|
| `/organizer/events` | My events: list, status filter, publish / cancel / archive / delete | organizer, admin |
| `/organizer/events/new` | New event form (saved as draft) | organizer, admin |
| `/organizer/events/:id/edit` | Edit form | owner, admin |
| `/admin/categories` | Categories: add, rename, delete if unused | admin |

## Mounting in `App.jsx`

```jsx
import { organizerRoutes, adminRoutes } from './modules/events';
import ProtectedRoute from './components/ProtectedRoute'; // Module 1

<Routes>
  {/* ... other modules ... */}
  <Route element={<ProtectedRoute allowedRoles={['organizer', 'admin']} />}>
    {organizerRoutes.map((r) => <Route key={r.path} path={r.path} element={r.element} />)}
  </Route>
  <Route element={<ProtectedRoute allowedRoles={['admin']} />}>
    {adminRoutes.map((r) => <Route key={r.path} path={r.path} element={r.element} />)}
  </Route>
</Routes>
```

The routes are mounted in `src/App.jsx` behind Module 1's `ProtectedRoute`.
Requests send Module 1's login token (`Authorization: Bearer <token>`).

## Configuration (`frontend/.env`)

```
VITE_API_URL=http://localhost:8080/api
```
