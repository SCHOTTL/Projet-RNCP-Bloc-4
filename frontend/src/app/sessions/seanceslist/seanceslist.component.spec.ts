import { ComponentFixture, TestBed } from '@angular/core/testing';
import { SeanceslistComponent } from './seanceslist.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockSeances = [
  {
    id: 1,
    date: new Date('2025-06-15'),
    contract_id: {
      client_id: { name: 'Acme Corp' },
      training_program_id: { name: 'Formation JS' }
    }
  },
  {
    id: 2,
    date: new Date('2025-06-22'),
    contract_id: {
      client_id: { name: 'Beta Inc' },
      training_program_id: { name: 'Formation Angular' }
    }
  }
];

describe('SeanceslistComponent', () => {
  let component: SeanceslistComponent;
  let fixture: ComponentFixture<SeanceslistComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getAllSeances']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getAllSeances.and.returnValue(of(mockSeances));

    await TestBed.configureTestingModule({
      declarations: [SeanceslistComponent],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(SeanceslistComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load seances and map to calendar events on init', () => {
    expect(apiSpy.getAllSeances).toHaveBeenCalled();
    const events = component.calendarOptions.events as { title: string, date: Date }[];
    expect(events.length).toBe(2);
    expect(events[0].title).toBe('Formation JS — Acme Corp');
    expect(events[1].title).toBe('Formation Angular — Beta Inc');
  });

  it('should set error when loading seances fails', () => {
    const err = { message: 'Erreur réseau' };
    apiSpy.getAllSeances.and.returnValue(throwError(() => err));
    component.displaySeances();
    expect(component.error).toEqual(err.message);
  });

  it('should initialize calendarOptions with dayGridMonth view', () => {
    expect(component.calendarOptions.initialView).toBe('dayGridMonth');
    expect(component.calendarOptions.locale).toBe('fr');
  });
});
