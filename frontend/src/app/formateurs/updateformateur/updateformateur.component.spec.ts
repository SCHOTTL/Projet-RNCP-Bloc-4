import { ComponentFixture, TestBed } from '@angular/core/testing';
import { UpdateformateurComponent } from './updateformateur.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { ActivatedRoute, Router } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { of} from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockFormateur = {
  id: 1, firstname: 'Alice', lastname: 'Martin', email: 'alice@mail.com',
  phone: '0600000000', type: 'Indépendant', sIRENSIRET: '123',
  legalInfos: 'infos', nda: 'nda'
};

describe('UpdateformateurComponent', () => {
  let component: UpdateformateurComponent;
  let fixture: ComponentFixture<UpdateformateurComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getFormateurById', 'updateFormateur']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getFormateurById.and.returnValue(of(mockFormateur));

    await TestBed.configureTestingModule({
      declarations: [UpdateformateurComponent],
      imports: [FormsModule],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy },
        { provide: ActivatedRoute, useValue: { snapshot: { paramMap: { get: () => '1' } } } }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(UpdateformateurComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load formateur data on init', () => {
    expect(apiSpy.getFormateurById).toHaveBeenCalledWith(1);
    expect(component.firstname).toBe('Alice');
    expect(component.lastname).toBe('Martin');
    expect(component.email).toBe('alice@mail.com');
    expect(component.legalInfos).toBe('infos');
  });

  it('should navigate to /formateurs on successful update', () => {
    apiSpy.updateFormateur.and.returnValue(of({}));
    component.id = 1;
    component.onSubmit();
    expect(apiSpy.updateFormateur).toHaveBeenCalledWith(1, jasmine.any(FormData));
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/formateurs']);
  });

  it('should set CV file on onFileChange for CV field', () => {
    const file = new File(['content'], 'cv.pdf', { type: 'application/pdf' });
    const mockEvent = { target: { files: [file] } } as unknown as Event;
    component.onFileChange(mockEvent, 'CV');
    expect(component.CV).toBe(file);
  });

  it('should set insurance file on onFileChange for insurance field', () => {
    const file = new File(['content'], 'ins.pdf', { type: 'application/pdf' });
    const mockEvent = { target: { files: [file] } } as unknown as Event;
    component.onFileChange(mockEvent, 'insurance');
    expect(component.insurance).toBe(file);
  });
});
