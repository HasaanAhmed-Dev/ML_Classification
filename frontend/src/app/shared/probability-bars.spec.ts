import { TestBed } from '@angular/core/testing';
import { ProbabilityBars } from './probability-bars';

describe('ProbabilityBars', () => {
  it('renders classes sorted by probability with percentages', async () => {
    const fixture = TestBed.createComponent(ProbabilityBars);
    fixture.componentRef.setInput('probabilities', { Benign: 0.1, Exfiltration: 0.7, Reconnaissance: 0.2 });
    await fixture.whenStable();
    const rows = Array.from((fixture.nativeElement as HTMLElement).querySelectorAll('li'))
      .map(li => `${li.querySelector('.name')?.textContent} ${li.querySelector('.val')?.textContent}`);
    expect(rows).toEqual(['Exfiltration 70.0%', 'Reconnaissance 20.0%', 'Benign 10.0%']);
  });
});
