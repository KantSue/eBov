import { ComponentFixture, TestBed } from '@angular/core/testing';
import { GraphiqueColonnes } from './graphique-colonnes';

describe('GraphiqueColonnes', () => {
  let fixture: ComponentFixture<GraphiqueColonnes>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({ imports: [GraphiqueColonnes] }).compileComponents();
    fixture = TestBed.createComponent(GraphiqueColonnes);
  });

  it('should create', () => {
    expect(fixture.componentInstance).toBeTruthy();
  });
});
