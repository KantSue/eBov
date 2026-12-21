import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { BovinService } from './bovin-service';

describe('BovinService', () => {
  let service: BovinService;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()]
    });
    service = TestBed.inject(BovinService);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});
