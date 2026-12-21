import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { IntrantService } from './intrant-service';

describe('IntrantService', () => {
  let service: IntrantService;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()]
    });
    service = TestBed.inject(IntrantService);
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });
});
