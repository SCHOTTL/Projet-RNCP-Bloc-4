import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FormateurbyidComponent } from './formateurbyid.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { ActivatedRoute, Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockFormateur = {
  id: 1, firstname: 'Alice', lastname: 'Martin', email: 'alice@mail.com',
  phone: '0600000000', type: 'Indépendant', sIRENSIRET: '', CV: '',
  insurance: '', legalInfos: '', nda: ''
};

describe('FormateurbyidComponent', () => {
  let component: FormateurbyidComponent;
  let fixture: ComponentFixture<FormateurbyidComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getFormateurById', 'deleteFormateur']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getFormateurById.and.returnValue(of(mockFormateur));

    await TestBed.configureTestingModule({
      declarations: [FormateurbyidComponent],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy },
        { provide: ActivatedRoute, useValue: { snapshot: { paramMap: { get: () => '1' } } } }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(FormateurbyidComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load the formateur on init', () => {
    expect(apiSpy.getFormateurById).toHaveBeenCalledWith(1);
    expect(component.formateur).toEqual(mockFormateur);
  });

  it('should set error when loading formateur fails', () => {
    apiSpy.getFormateurById.and.returnValue(throwError(() => ({ message: 'Non trouvé' })));
    component.displayFormateurById(99);
    expect(component.error).toBe('Non trouvé');
  });

  it('should navigate to /formateurs after deletion', () => {
    apiSpy.deleteFormateur.and.returnValue(of({}));
    component.deleteFormateur(1);
    expect(apiSpy.deleteFormateur).toHaveBeenCalledWith(1);
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/formateurs']);
  });

  it('should set error when deletion fails', () => {
    apiSpy.deleteFormateur.and.returnValue(throwError(() => ({ message: 'Erreur suppression' })));
    component.deleteFormateur(1);
    expect(component.error).toBe('Erreur suppression');
  });
});
