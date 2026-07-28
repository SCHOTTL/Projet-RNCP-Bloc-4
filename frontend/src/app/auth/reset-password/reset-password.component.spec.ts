import { ComponentFixture, TestBed } from '@angular/core/testing';
import { ResetPasswordComponent } from './reset-password.component';
import { ActivatedRoute, Router } from '@angular/router';
import { HttpClientTestingModule, HttpTestingController } from '@angular/common/http/testing';
import { FormsModule } from '@angular/forms';
import { NO_ERRORS_SCHEMA } from '@angular/core';
import { environment } from '../../../environments/environment';

describe('ResetPasswordComponent', () => {
  let component: ResetPasswordComponent;
  let fixture: ComponentFixture<ResetPasswordComponent>;
  let routerSpy: jasmine.SpyObj<Router>;
  let httpMock: HttpTestingController;

  beforeEach(async () => {
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);

    await TestBed.configureTestingModule({
      declarations: [ResetPasswordComponent],
      imports: [FormsModule, HttpClientTestingModule],
      providers: [
        { provide: Router, useValue: routerSpy },
        { provide: ActivatedRoute, useValue: { snapshot: { paramMap: { get: () => 'abc123' } } } }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(ResetPasswordComponent);
    component = fixture.componentInstance;
    httpMock = TestBed.inject(HttpTestingController);
    fixture.detectChanges();
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load the token from route params on init', () => {
    expect(component.token).toBe('abc123');
  });

  it('should set errorMessage when passwords do not match', () => {
    component.password = 'pass1';
    component.confirm = 'pass2';
    component.onSubmit();
    expect(component.errorMessage).toBe('Les mots de passe ne correspondent pas.');
  });

  it('should not make HTTP request when passwords do not match', () => {
    component.password = 'pass1';
    component.confirm = 'pass2';
    component.onSubmit();
    httpMock.expectNone(`${environment.apiUrl}/reset-password/abc123`);
  });

  it('should navigate to /login on success', () => {
    component.password = 'newpass';
    component.confirm = 'newpass';
    component.token = 'abc123';
    component.onSubmit();
    const req = httpMock.expectOne(`${environment.apiUrl}/reset-password/abc123`);
    expect(req.request.method).toBe('POST');
    expect(req.request.body).toEqual({ password: 'newpass' });
    req.flush({});
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/login']);
  });

  it('should set errorMessage on HTTP error', () => {
    component.password = 'newpass';
    component.confirm = 'newpass';
    component.token = 'abc123';
    component.onSubmit();
    const req = httpMock.expectOne(`${environment.apiUrl}/reset-password/abc123`);
    req.flush('Error', { status: 400, statusText: 'Bad Request' });
    expect(component.errorMessage).toBe('Token invalide ou expiré.');
  });
});
