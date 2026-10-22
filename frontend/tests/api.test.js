import { describe, it } from 'node:test';
import assert from 'node:assert';
import { ApiError, fetchEvents } from '../src/api.js';

describe('Frontend API Client (Module 3)', () => {
  it('ApiError should encapsulate status, message, and error data', () => {
    const error = new ApiError('Event not found', 404, { error: 'Event not found' });
    assert.strictEqual(error.name, 'ApiError');
    assert.strictEqual(error.status, 404);
    assert.strictEqual(error.message, 'Event not found');
    assert.deepStrictEqual(error.data, { error: 'Event not found' });
  });

  it('fetchEvents builds query strings without undefined, null, or empty values', async () => {
    // Mock global fetch to inspect request URL
    const originalFetch = global.fetch;
    let requestedUrl = '';

    global.fetch = async (url) => {
      requestedUrl = url;
      return {
        ok: true,
        headers: new Headers({ 'content-type': 'application/json' }),
        json: async () => [{ id: 1, title: 'Test Event' }],
      };
    };

    try {
      const filters = {
        q: '  machine learning  ',
        category_id: 1,
        organizer_id: '',
        location: null,
        available: '1',
        date_from: '2026-11-01',
        date_to: undefined,
        sort: 'upcoming',
      };

      const result = await fetchEvents(filters);
      assert.strictEqual(result.length, 1);
      assert.strictEqual(result[0].title, 'Test Event');

      const urlObj = new URL(requestedUrl, 'http://localhost');
      assert.strictEqual(urlObj.searchParams.get('q'), 'machine learning');
      assert.strictEqual(urlObj.searchParams.get('category_id'), '1');
      assert.strictEqual(urlObj.searchParams.get('available'), '1');
      assert.strictEqual(urlObj.searchParams.get('date_from'), '2026-11-01');
      assert.strictEqual(urlObj.searchParams.get('sort'), 'upcoming');

      // Verify null/empty/undefined parameters were omitted
      assert.strictEqual(urlObj.searchParams.has('organizer_id'), false);
      assert.strictEqual(urlObj.searchParams.has('location'), false);
      assert.strictEqual(urlObj.searchParams.has('date_to'), false);
    } finally {
      global.fetch = originalFetch;
    }
  });

  it('fetchEvents propagates HTTP error messages correctly', async () => {
    const originalFetch = global.fetch;
    global.fetch = async () => ({
      ok: false,
      status: 400,
      headers: new Headers({ 'content-type': 'application/json' }),
      json: async () => ({ error: 'date_from cannot be later than date_to' }),
    });

    try {
      await assert.rejects(
        async () => {
          await fetchEvents({ date_from: '2026-12-31', date_to: '2026-01-01' });
        },
        (err) => {
          assert.strictEqual(err.name, 'ApiError');
          assert.strictEqual(err.status, 400);
          assert.strictEqual(err.message, 'date_from cannot be later than date_to');
          return true;
        }
      );
    } finally {
      global.fetch = originalFetch;
    }
  });
});
