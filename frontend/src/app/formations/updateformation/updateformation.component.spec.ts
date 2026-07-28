import { ComponentFixture, TestBed } from '@angular/core/testing';
import { UpdateformationComponent } from './updateformation.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { ActivatedRoute, Router } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockFormation = {
  id: 1, name: 'Formation JS', global_objective: 'Apprendre JS',
  educational_objective: 'Maîtriser les bases', program: 'Module 1',
  duration: 14, prerequisites: 'Aucun', participants: 10,
  horaires: '9h-17h', status: true, publicVise: 'Développeurs',
  rythm: 'Hebdomadaire', place: 'Paris', price: 1000,
  contact: 'contact@test.com', trainer: { id: 2 }
};

const mockFormateurs = {
  data: [
    { id: 1, firstname: 'Alice', lastname: 'Martin' },
    { id: 2, firstname: 'Bob', lastname: 'Dupont' }
  ]
};

describe('UpdateformationComponent', () => {
  let component: UpdateformationComponent;
  let fixture: ComponentFixture<UpdateformationComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getFormationById', 'updateFormation', 'getAllFormateurs']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getFormationById.and.returnValue(of(mockFormation));
    apiSpy.getAllFormateurs.and.returnValue(of(mockFormateurs));

    await TestBed.configureTestingModule({
      declarations: [UpdateformationComponent],
      imports: [FormsModule],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy },
        { provide: ActivatedRoute, useValue: { snapshot: { paramMap: { get: () => '1' } } } }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(UpdateformationComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load formation data and formateurs on init', () => {
    expect(apiSpy.getFormationById).toHaveBeenCalledWith(1);
    expect(apiSpy.getAllFormateurs).toHaveBeenCalled();
    expect(component.name).toBe('Formation JS');
    expect(component.place).toBe('Paris');
    expect(component.trainer_id).toBe(2);
    expect(component.formateurs.length).toBe(2);
  });

  it('should set errorMessage when loading formation fails', () => {
    apiSpy.getFormationById.and.returnValue(throwError(() => ({ message: 'Non trouvé' })));
    component.ngOnInit();
    expect(component.errorMessage).toBe('Non trouvé');
  });

  it('should navigate to /formations/:id on successful update', () => {
    apiSpy.updateFormation.and.returnValue(of({}));
    component.id = 1;
    component.onSubmit();
    expect(apiSpy.updateFormation).toHaveBeenCalledWith(1, jasmine.any(FormData));
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/formations', 1]);
  });

  it('should set errorMessage on update failure', () => {
    apiSpy.updateFormation.and.returnValue(throwError(() => new Error('Error')));
    component.onSubmit();
    expect(component.errorMessage).toBe('Erreur lors de la modification. Veuillez réessayer.');
  });
});
