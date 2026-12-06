import { test } from 'node:test';
import assert from 'node:assert/strict';
import { describeRegistration, describeSeats, registerButtonLabel } from '../src/modules/registrations/labels.js';

test('describeRegistration covers every status', () => {
  assert.match(describeRegistration(null), /not registered/);
  assert.match(describeRegistration({ status: 'confirmed' }), /confirmed/);
  assert.match(describeRegistration({ status: 'waitlisted', position: 2 }), /position 2/);
  assert.match(describeRegistration({ status: 'cancelled' }), /cancelled/);
});

test('registerButtonLabel: free seats and an empty queue mean a normal registration', () => {
  assert.equal(registerButtonLabel({ free_seats: 3, waitlist_size: 0 }), 'Register');
  assert.equal(registerButtonLabel({ free_seats: 0, waitlist_size: 0 }), 'Join the waiting list');
  // a newcomer never jumps the queue, even when a seat is free (backend rule)
  assert.equal(registerButtonLabel({ free_seats: 1, waitlist_size: 2 }), 'Join the waiting list');
});

test('describeSeats', () => {
  assert.equal(describeSeats({ capacity: 10, free_seats: 4, waitlist_size: 0 }), '4 of 10 seats left');
  assert.equal(describeSeats({ capacity: 1, free_seats: 0, waitlist_size: 2 }), 'Full – 2 waiting');
  assert.equal(describeSeats({ capacity: 1, free_seats: 0, waitlist_size: 0 }), 'Full');
  assert.equal(describeSeats(null), '');
});
