import { ComponentFixture, TestBed } from '@angular/core/testing';
import { GraphiqueAnneau } from './graphique-anneau';

describe('GraphiqueAnneau', () => {
  let fixture: ComponentFixture<GraphiqueAnneau>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({ imports: [GraphiqueAnneau] }).compileComponents();
    fixture = TestBed.createComponent(GraphiqueAnneau);
  });

  it('should create', () => {
    expect(fixture.componentInstance).toBeTruthy();
  });
});
