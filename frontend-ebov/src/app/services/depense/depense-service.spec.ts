import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { DepenseService } from './depense-service';

describe('DepenseService', () => {
  let service: DepenseService;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()]
    });
    service = TestBed.inject(DepenseService);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});
