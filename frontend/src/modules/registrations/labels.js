// Module 4 – wording for a registration, shared by the pages (and covered by frontend/tests).

/** Short text shown to the participant for a registration returned by the API. */
export function describeRegistration(registration) {
  if (!registration) return 'You are not registered for this event.';
  if (registration.status === 'confirmed') return 'You are registered: your seat is confirmed.';
  if (registration.status === 'waitlisted') {
    return `You are on the waiting list, position ${registration.position}. You will be confirmed automatically if a seat is freed.`;
  }
  return 'Your registration was cancelled.';
}

/** Label of the main button: a full event means joining the waiting list. */
export function registerButtonLabel(seats) {
  if (!seats) return 'Register';
  return seats.free_seats > 0 && seats.waitlist_size === 0 ? 'Register' : 'Join the waiting list';
}

/** "3 seats left" / "Full – 2 waiting". */
export function describeSeats(seats) {
  if (!seats) return '';
  if (seats.free_seats > 0) return `${seats.free_seats} of ${seats.capacity} seats left`;
  return seats.waitlist_size > 0 ? `Full – ${seats.waitlist_size} waiting` : 'Full';
}
