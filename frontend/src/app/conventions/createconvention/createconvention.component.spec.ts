import { ComponentFixture, TestBed } from '@angular/core/testing';
import { CreateconventionComponent } from './createconvention.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockClients = { data: [{ id: 1, name: 'Acme Corp' }, { id: 2, name: 'Beta Inc' }] };
const mockFormations = { data: [{ id: 1, name: 'Formation JS' }, { id: 2, name: 'Formation Angular' }] };

describe('CreateconventionComponent', () => {
  let component: CreateconventionComponent;
  let fixture: ComponentFixture<CreateconventionComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getAllClients', 'getAllFormations', 'addConvention']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getAllClients.and.returnValue(of(mockClients));
    apiSpy.getAllFormations.and.returnValue(of(mockFormations));

    await TestBed.configureTestingModule({
      declarations: [CreateconventionComponent],
      imports: [FormsModule],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(CreateconventionComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load clients and formations on init', () => {
    expect(apiSpy.getAllClients).toHaveBeenCalled();
    expect(apiSpy.getAllFormations).toHaveBeenCalled();
    expect(component.clients.length).toBe(2);
    expect(component.formations.length).toBe(2);
  });

  it('should initialize with one empty participant and one empty date', () => {
    expect(component.participants.length).toBe(1);
    expect(component.participants[0]).toEqual({ name: '', email: '', job: '' });
    expect(component.dates.length).toBe(1);
    expect(component.dates[0]).toBe('');
  });

  it('should add a participant', () => {
    component.addParticipant();
    expect(component.participants.length).toBe(2);
    expect(component.participants[1]).toEqual({ name: '', email: '', job: '' });
  });

  it('should remove a participant by index', () => {
    component.addParticipant();
    component.participants[0].name = 'Jean';
    component.removeParticipant(0);
    expect(component.participants.length).toBe(1);
    expect(component.participants[0].name).toBe('');
  });

  it('should add a date', () => {
    component.addDate();
    expect(component.dates.length).toBe(2);
    expect(component.dates[1]).toBe('');
  });

  it('should remove a date by index', () => {
    component.dates = ['2025-01-01', '2025-01-08'];
    component.removeDate(0);
    expect(component.dates.length).toBe(1);
    expect(component.dates[0]).toBe('2025-01-08');
  });

  it('should navigate to /conventions on successful submit', () => {
    apiSpy.addConvention.and.returnValue(of({}));
    component.client_id = 1;
    component.training_program_id = 1;
    component.onSubmit();
    expect(apiSpy.addConvention).toHaveBeenCalled();
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/conventions']);
  });

  it('should set errorMessage on submit failure', () => {
    apiSpy.addConvention.and.returnValue(throwError(() => new Error('Error')));
    component.onSubmit();
    expect(component.errorMessage).toBe('Erreur lors de la création.');
  });

  it('should set errorMessage when loading clients fails', () => {
    apiSpy.getAllClients.and.returnValue(throwError(() => ({ message: 'Erreur clients' })));
    component.ngOnInit();
    expect(component.errorMessage).toBe('Erreur clients');
  });
});
