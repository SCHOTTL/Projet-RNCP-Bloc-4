import { ComponentFixture, TestBed } from '@angular/core/testing';
import { ParticipantslistComponent } from './participantslist.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockResponse = {
  data: [
    { id: 1, name: 'Jean Dupont', email: 'jean@mail.com', job: 'Développeur' },
    { id: 2, name: 'Marie Curie', email: 'marie@mail.com', job: 'Scientifique' }
  ],
  total: 2,
  totalPages: 1
};

describe('ParticipantslistComponent', () => {
  let component: ParticipantslistComponent;
  let fixture: ComponentFixture<ParticipantslistComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getAllParticipants', 'deleteParticipant']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getAllParticipants.and.returnValue(of(mockResponse));

    await TestBed.configureTestingModule({
      declarations: [ParticipantslistComponent],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(ParticipantslistComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load participants on init', () => {
    expect(apiSpy.getAllParticipants).toHaveBeenCalledWith(1);
    expect(component.participants.length).toBe(2);
    expect(component.total).toBe(2);
    expect(component.totalPages).toBe(1);
  });

  it('should set error when loading participants fails', () => {
    const err = { message: 'Erreur réseau' };
    apiSpy.getAllParticipants.and.returnValue(throwError(() => err));
    component.displayParticipants();
    expect(component.error).toEqual(err.message);
  });

  it('should navigate to next page', () => {
    component.totalPages = 3;
    component.goToPage(2);
    expect(component.currentPage).toBe(2);
    expect(apiSpy.getAllParticipants).toHaveBeenCalledWith(2);
  });

  it('should not navigate to invalid page', () => {
    component.totalPages = 3;
    component.currentPage = 1;
    component.goToPage(0);
    expect(component.currentPage).toBe(1);
  });

  it('should delete a participant and refresh the list', () => {
    apiSpy.deleteParticipant.and.returnValue(of({}));
    component.onDelete(1);
    expect(apiSpy.deleteParticipant).toHaveBeenCalledWith(1);
    expect(apiSpy.getAllParticipants).toHaveBeenCalled();
  });

  it('should set error when delete fails', () => {
    apiSpy.deleteParticipant.and.returnValue(throwError(() => ({ message: 'Suppression impossible' })));
    component.onDelete(1);
    expect(component.error).toBe('Suppression impossible');
  });
});
