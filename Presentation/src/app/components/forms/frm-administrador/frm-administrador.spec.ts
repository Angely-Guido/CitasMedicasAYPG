import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FrmAdministrador } from './frm-administrador';

describe('FrmAdministrador', () => {
  let component: FrmAdministrador;
  let fixture: ComponentFixture<FrmAdministrador>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [FrmAdministrador],
    }).compileComponents();

    fixture = TestBed.createComponent(FrmAdministrador);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
