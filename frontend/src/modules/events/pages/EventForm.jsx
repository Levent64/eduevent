import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { createEvent, getEvent, updateEvent } from '../api/eventsApi.js';
import { listCategories } from '../api/categoriesApi.js';
import { describeError } from '../api/client.js';
import { EVENTS_PATHS } from '../paths.js';

const EMPTY = {
  title: '',
  description: '',
  presenter: '',
  venue: '',
  starts_at: '',
  ends_at: '',
  capacity: '',
  category_id: '',
};

// "2027-03-10 10:00:00" (API) <-> "2027-03-10T10:00" (<input type="datetime-local">)
const toInput = (value) => (value ? value.slice(0, 16).replace(' ', 'T') : '');

/** Create (FR-E1) and edit (FR-E3) form. Field errors come from the API's 422 response. */
export default function EventForm() {
  const { id } = useParams();
  const isEdit = Boolean(id);
  const navigate = useNavigate();

  const [values, setValues] = useState(EMPTY);
  const [categories, setCategories] = useState([]);
  const [status, setStatus] = useState('draft');
  const [fieldErrors, setFieldErrors] = useState({});
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    let active = true;
    async function load() {
      try {
        const [cats, event] = await Promise.all([listCategories(), isEdit ? getEvent(id) : null]);
        if (!active) return;
        setCategories(cats);
        if (event) {
          setStatus(event.status);
          setValues({
            title: event.title ?? '',
            description: event.description ?? '',
            presenter: event.presenter ?? '',
            venue: event.venue ?? '',
            starts_at: toInput(event.starts_at),
            ends_at: toInput(event.ends_at),
            capacity: String(event.capacity ?? ''),
            category_id: String(event.category_id ?? ''),
          });
        }
      } catch (e) {
        if (active) setError(describeError(e));
      } finally {
        if (active) setLoading(false);
      }
    }
    load();
    return () => {
      active = false;
    };
  }, [id, isEdit]);

  function update(field) {
    return (e) => setValues((v) => ({ ...v, [field]: e.target.value }));
  }

  async function handleSubmit(e) {
    e.preventDefault();
    setSaving(true);
    setError('');
    setFieldErrors({});
    const payload = {
      ...values,
      capacity: values.capacity === '' ? '' : Number(values.capacity),
      category_id: values.category_id === '' ? '' : Number(values.category_id),
    };
    try {
      if (isEdit) {
        await updateEvent(id, payload);
      } else {
        await createEvent(payload);
      }
      navigate(EVENTS_PATHS.dashboard);
    } catch (err) {
      setError(describeError(err));
      setFieldErrors(err.fieldErrors ?? {});
    } finally {
      setSaving(false);
    }
  }

  if (loading) return <div className="m2-page"><p className="m2-muted">Loading…</p></div>;

  const readOnly = isEdit && (status === 'cancelled' || status === 'archived');

  const field = (name, label, input, hint) => (
    <div className={`m2-field ${fieldErrors[name] ? 'm2-field--error' : ''}`}>
      <label htmlFor={`m2-${name}`}>{label}</label>
      {input}
      {hint && !fieldErrors[name] && <small className="m2-muted">{hint}</small>}
      {fieldErrors[name] && <small className="m2-field__error">{fieldErrors[name]}</small>}
    </div>
  );

  return (
    <div className="m2-page m2-page--narrow">
      <h1>{isEdit ? 'Edit event' : 'New event'}</h1>
      {!isEdit && <p className="m2-muted">A new event is saved as a draft. Publish it from “My events”.</p>}
      {readOnly && <p className="m2-alert m2-alert--error">This event is {status} and can no longer be edited.</p>}
      {error && <p className="m2-alert m2-alert--error">{error}</p>}

      <form className="m2-form" onSubmit={handleSubmit} noValidate>
        <fieldset disabled={readOnly || saving}>
          {field('title', 'Title *', <input id="m2-title" value={values.title} onChange={update('title')} maxLength={200} required />)}
          {field('description', 'Description', <textarea id="m2-description" rows={4} value={values.description} onChange={update('description')} />)}
          <div className="m2-form__row">
            {field('starts_at', 'Start *', <input id="m2-starts_at" type="datetime-local" value={values.starts_at} onChange={update('starts_at')} required />)}
            {field('ends_at', 'End *', <input id="m2-ends_at" type="datetime-local" value={values.ends_at} onChange={update('ends_at')} required />)}
          </div>
          <div className="m2-form__row">
            {field('venue', 'Venue *', <input id="m2-venue" value={values.venue} onChange={update('venue')} maxLength={200} required />)}
            {field('presenter', 'Presenter', <input id="m2-presenter" value={values.presenter} onChange={update('presenter')} maxLength={150} />)}
          </div>
          <div className="m2-form__row">
            {field('category_id', 'Category *', (
              <select id="m2-category_id" value={values.category_id} onChange={update('category_id')} required>
                <option value="">Choose…</option>
                {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
              </select>
            ))}
            {field('capacity', 'Capacity *', <input id="m2-capacity" type="number" min="1" step="1" value={values.capacity} onChange={update('capacity')} required />, 'Number of seats, at least 1')}
          </div>
        </fieldset>

        <div className="m2-form__buttons">
          <Link className="m2-button" to={EVENTS_PATHS.dashboard}>Back</Link>
          {!readOnly && (
            <button className="m2-button m2-button--primary" type="submit" disabled={saving}>
              {saving ? 'Saving…' : isEdit ? 'Save changes' : 'Create draft'}
            </button>
          )}
        </div>
      </form>
    </div>
  );
}
