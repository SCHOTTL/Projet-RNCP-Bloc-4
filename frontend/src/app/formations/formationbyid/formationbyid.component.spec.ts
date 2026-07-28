import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FormationbyidComponent } from './formationbyid.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { AuthService } from '../../auth.service';
import { ActivatedRoute, Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockFormation = {
  id: 1, name: 'Formation JS', global_objective: 'Apprendre JS',
  educational_objective: '', program: '', duration: 14,
  prerequisites: '', participants: 10, horaires: '9h-17h',
  status: true, publicVise: '', rythm: '', place: 'Paris',
  price: 1000, min_participants: '5', contact: '',
  training_program_file: '', trainer_id: '1'
};

describe('FormationbyidComponent', () => {
  let component: FormationbyidComponent;
  let fixture: ComponentFixture<FormationbyidComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;
  let authServiceSpy: jasmine.SpyObj<AuthService>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getFormationById', 'deleteFormation']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    authServiceSpy = jasmine.createSpyObj('AuthService', ['getRole']);
    apiSpy.getFormationById.and.returnValue(of(mockFormation));
    authServiceSpy.getRole.and.returnValue('ROLE_ADMIN');

    await TestBed.configureTestingModule({
      declarations: [FormationbyidComponent],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy },
        { provide: AuthService, useValue: authServiceSpy },
        { provide: ActivatedRoute, useValue: { snapshot: { paramMap: { get: () => '1' } } } }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(FormationbyidComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should return role from authService', () => {
    expect(component.role).toBe('ROLE_ADMIN');
  });

  it('should load the formation on init', () => {
    expect(apiSpy.getFormationById).toHaveBeenCalledWith(1);
    expect(component.formation).toEqual(mockFormation);
  });

  it('should set error when loading formation fails', () => {
    apiSpy.getFormationById.and.returnValue(throwError(() => ({ message: 'Non trouvé' })));
    component.displayFormationById(99);
    expect(component.error).toBe('Non trouvé');
  });

  it('should navigate to /formations after deletion', () => {
    apiSpy.deleteFormation.and.returnValue(of({}));
    component.onDelete(1);
    expect(apiSpy.deleteFormation).toHaveBeenCalledWith(1);
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/formations']);
  });

  it('should set error when deletion fails', () => {
    apiSpy.deleteFormation.and.returnValue(throwError(() => ({ message: 'Erreur suppression' })));
    component.onDelete(1);
    expect(component.error).toBe('Erreur suppression');
  });
});
