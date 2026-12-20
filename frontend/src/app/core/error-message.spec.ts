import { HttpErrorResponse } from '@angular/common/http';
import { errorMessage } from './error-message';

describe('errorMessage', () => {
  it('explains an unreachable API', () => {
    expect(errorMessage(new HttpErrorResponse({ status: 0 }))).toContain('Cannot reach the API');
  });

  it('includes the API error and its details', () => {
    const err = new HttpErrorResponse({ status: 400, error: { error: 'Input schema mismatch', details: { missing: ['Protocol'] } } });
    expect(errorMessage(err)).toBe('Input schema mismatch (missing: Protocol)');
  });

  it('falls back to the status code', () => {
    expect(errorMessage(new HttpErrorResponse({ status: 503 }))).toBe('HTTP 503');
    expect(errorMessage(new Error('x'))).toBe('Unexpected error');
  });
});
