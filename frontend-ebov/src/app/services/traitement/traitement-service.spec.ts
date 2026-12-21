import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { TraitementService } from './traitement-service';

describe('TraitementService', () => {
  let service: TraitementService;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()]
    });
    service = TestBed.inject(TraitementService);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});
