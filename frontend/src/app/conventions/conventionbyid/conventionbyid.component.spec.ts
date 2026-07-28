import { ComponentFixture, TestBed } from '@angular/core/testing';
import { ConventionbyidComponent } from './conventionbyid.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { ActivatedRoute, Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockConvention = {
  id: 1,
  rythm: 'Hebdomadaire',
  participants: 10,
  sessions: 5,
  convention_file: 'convention.pdf',
  client_id: {
    name: 'Acme Corp', sIRENSIRET: '123', representative: 'Alice',
    job: 'CEO', email: 'alice@acme.com', phone: '06', address: '1 rue', postalCode: 75001, city: 'Paris'
  },
  training_program_id: {
    name: 'Formation JS', duration: 14, horaires: '9h-17h',
    rythm: 'Hebdo', place: 'Paris', price: 1000, contact: 'contact@test.com', trainer_id: '1'
  }
};

describe('ConventionbyidComponent', () => {
  let component: ConventionbyidComponent;
  let fixture: ComponentFixture<ConventionbyidComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getConventionById', 'deleteConvention']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getConventionById.and.returnValue(of(mockConvention));

    await TestBed.configureTestingModule({
      declarations: [ConventionbyidComponent],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy },
        { provide: ActivatedRoute, useValue: { snapshot: { paramMap: { get: () => '1' } } } }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(ConventionbyidComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load the convention on init', () => {
    expect(apiSpy.getConventionById).toHaveBeenCalledWith(1);
    expect(component.convention).toEqual(mockConvention);
  });

  it('should set error when loading convention fails', () => {
    const err = { message: 'Non trouvée' };
    apiSpy.getConventionById.and.returnValue(throwError(() => err));
    component.displayConventionById(99);
    expect(component.error).toEqual(err.message);
  });

  it('should navigate to /conventions after deletion', () => {
    apiSpy.deleteConvention.and.returnValue(of({}));
    component.deleteConvention(1);
    expect(apiSpy.deleteConvention).toHaveBeenCalledWith(1);
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/conventions']);
  });

  it('should set error when deletion fails', () => {
    apiSpy.deleteConvention.and.returnValue(throwError(() => ({ message: 'Erreur suppression' })));
    component.deleteConvention(1);
    expect(component.error).toBe('Erreur suppression');
  });
});
