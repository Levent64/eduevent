import { useEffect, useState } from 'react';
import { createCategory, deleteCategory, listCategories, renameCategory } from '../api/categoriesApi.js';
import { describeError } from '../api/client.js';

/** Category management (FR-E6). The API allows changes for administrators only. */
export default function CategoriesPage() {
  const [categories, setCategories] = useState([]);
  const [newName, setNewName] = useState('');
  const [editing, setEditing] = useState(null); // {id, name}
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(true);

  async function load() {
    try {
      setCategories(await listCategories());
    } catch (e) {
      setError(describeError(e));
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    load();
  }, []);

  async function run(action) {
    setError('');
    try {
      await action();
      await load();
      return true;
    } catch (e) {
      setError([describeError(e), ...Object.values(e.fieldErrors ?? {})].join(' '));
      return false;
    }
  }

  async function handleCreate(e) {
    e.preventDefault();
    if (await run(() => createCategory(newName))) setNewName('');
  }

  async function handleRename(e) {
    e.preventDefault();
    if (await run(() => renameCategory(editing.id, editing.name))) setEditing(null);
  }

  return (
    <div className="m2-page m2-page--narrow">
      <h1>Event categories</h1>
      <p className="m2-muted">A category that is used by an event cannot be deleted.</p>
      {error && <p className="m2-alert m2-alert--error">{error}</p>}

      <form className="m2-inline-form" onSubmit={handleCreate}>
        <input
          aria-label="New category name"
          placeholder="New category name"
          value={newName}
          maxLength={80}
          onChange={(e) => setNewName(e.target.value)}
        />
        <button className="m2-button m2-button--primary" type="submit" disabled={!newName.trim()}>Add</button>
      </form>

      {loading ? (
        <p className="m2-muted">Loading…</p>
      ) : (
        <ul className="m2-list">
          {categories.map((c) => (
            <li key={c.id} className="m2-list__item">
              {editing?.id === c.id ? (
                <form className="m2-inline-form" onSubmit={handleRename}>
                  <input
                    aria-label="Category name"
                    value={editing.name}
                    maxLength={80}
                    autoFocus
                    onChange={(e) => setEditing({ ...editing, name: e.target.value })}
                  />
                  <button className="m2-button m2-button--small m2-button--primary" type="submit">Save</button>
                  <button className="m2-button m2-button--small" type="button" onClick={() => setEditing(null)}>Cancel</button>
                </form>
              ) : (
                <>
                  <span>{c.name}</span>
                  <div className="m2-actions">
                    <button className="m2-button m2-button--small" type="button" onClick={() => setEditing({ id: c.id, name: c.name })}>Rename</button>
                    <button
                      className="m2-button m2-button--small m2-button--danger"
                      type="button"
                      onClick={() => window.confirm(`Delete the category "${c.name}"?`) && run(() => deleteCategory(c.id))}
                    >
                      Delete
                    </button>
                  </div>
                </>
              )}
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
