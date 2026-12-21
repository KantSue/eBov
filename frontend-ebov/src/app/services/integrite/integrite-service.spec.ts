import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { IntegriteService } from './integrite-service';

describe('IntegriteService', () => {
  let service: IntegriteService;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()]
    });
    service = TestBed.inject(IntegriteService);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});
