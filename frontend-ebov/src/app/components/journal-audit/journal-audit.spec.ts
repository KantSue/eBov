import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { JournalAudit } from './journal-audit';

describe('JournalAudit', () => {
  let component: JournalAudit;
  let fixture: ComponentFixture<JournalAudit>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [JournalAudit],
      providers: [provideHttpClient(), provideHttpClientTesting(), provideRouter([])],
    }).compileComponents();

    fixture = TestBed.createComponent(JournalAudit);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
