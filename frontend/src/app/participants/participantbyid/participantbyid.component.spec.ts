import { ComponentFixture, TestBed } from '@angular/core/testing';
import { ParticipantbyidComponent } from './participantbyid.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { ActivatedRoute, Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockParticipant = {
  id: 1, name: 'Jean Dupont', email: 'jean@mail.com', job: 'Développeur'
};

describe('ParticipantbyidComponent', () => {
  let component: ParticipantbyidComponent;
  let fixture: ComponentFixture<ParticipantbyidComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getParticipantById', 'deleteParticipant']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getParticipantById.and.returnValue(of(mockParticipant));

    await TestBed.configureTestingModule({
      declarations: [ParticipantbyidComponent],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy },
        { provide: ActivatedRoute, useValue: { snapshot: { paramMap: { get: () => '1' } } } }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(ParticipantbyidComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load the participant on init', () => {
    expect(apiSpy.getParticipantById).toHaveBeenCalledWith(1);
    expect(component.participant).toEqual(mockParticipant);
  });

  it('should set error when loading participant fails', () => {
    const err = { message: 'Non trouvé' };
    apiSpy.getParticipantById.and.returnValue(throwError(() => err));
    component.displayFormateur(99);
    expect(component.error).toEqual(err.message);
  });

  it('should navigate to /participants after deletion', () => {
    apiSpy.deleteParticipant.and.returnValue(of({}));
    component.onDelete(1);
    expect(apiSpy.deleteParticipant).toHaveBeenCalledWith(1);
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/participants']);
  });

  it('should set error when deletion fails', () => {
    apiSpy.deleteParticipant.and.returnValue(throwError(() => ({ message: 'Erreur suppression' })));
    component.onDelete(1);
    expect(component.error).toBe('Erreur suppression');
  });
});
