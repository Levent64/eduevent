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

Note: Module 1's current mock login uses the roles `admin` and `user`; the
backend roles are `admin`, `organizer`, `participant`. Until that is aligned,
the routes can be mounted without `ProtectedRoute` – the backend checks the
role on every request anyway (401 / 403 are shown as messages).

## Configuration (`frontend/.env`)

```
VITE_API_URL=http://localhost:8080
# Only after Module 1's session login exists and the backend sends
# Access-Control-Allow-Credentials: true
VITE_API_WITH_CREDENTIALS=false
```
