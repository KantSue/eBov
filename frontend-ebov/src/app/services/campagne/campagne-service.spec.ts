import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { CampagneService } from './campagne-service';

describe('CampagneService', () => {
  let service: CampagneService;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()]
    });
    service = TestBed.inject(CampagneService);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});
