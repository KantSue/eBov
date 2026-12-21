import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { PreuveBon } from './preuve-bon';

describe('PreuveBon', () => {
  let fixture: ComponentFixture<PreuveBon>;
  let http: HttpTestingController;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [PreuveBon],
      providers: [provideHttpClient(), provideHttpClientTesting()],
    }).compileComponents();
    http = TestBed.inject(HttpTestingController);
    fixture = TestBed.createComponent(PreuveBon);
    fixture.componentRef.setInput('signature', 'rsa-pss-sha256:abc');
    fixture.componentRef.setInput('documentSigne', '{"montant":"1000.00","date":"2026-12-13","type":"lait"}');
    fixture.componentRef.setInput('lien', 'http://localhost:4200/verifier/abc');
    fixture.componentRef.setInput('jeton', 'abc');
    fixture.detectChanges();
  });

  function repondre(authentique: boolean): string {
    http.expectOne((requete) => requete.url.endsWith('/verifier/abc')).flush({
      authentique,
      message: '',
      controles: { signature: authentique, chainage: authentique },
    });
    fixture.detectChanges();
    return (fixture.nativeElement as HTMLElement).innerHTML;
  }

  it('affiche un bon authentique quand la signature est valide', () => {
    const html = repondre(true);
    expect(html).toContain('Bon authentique');
    expect(html).toContain('QR code');
  });

  it('signale un bon altere quand la signature ne correspond plus', () => {
    const html = repondre(false);
    expect(html).toContain('Bon altéré');
    expect(html).not.toContain('Bon authentique');
  });
});
