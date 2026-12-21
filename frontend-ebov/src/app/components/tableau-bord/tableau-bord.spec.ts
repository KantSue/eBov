import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { TableauBord } from './tableau-bord';

describe('TableauBord', () => {
  let component: TableauBord;
  let fixture: ComponentFixture<TableauBord>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [TableauBord],
      providers: [provideHttpClient(), provideHttpClientTesting(), provideRouter([])],
    }).compileComponents();

    fixture = TestBed.createComponent(TableauBord);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
