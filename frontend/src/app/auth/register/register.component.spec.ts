import { ComponentFixture, TestBed } from '@angular/core/testing';
import { RegisterComponent } from './register.component';
import { AuthService } from '../../auth.service';
import { Router } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

describe('RegisterComponent', () => {
  let component: RegisterComponent;
  let fixture: ComponentFixture<RegisterComponent>;
  let authServiceSpy: jasmine.SpyObj<AuthService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    authServiceSpy = jasmine.createSpyObj('AuthService', ['register']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);

    await TestBed.configureTestingModule({
      declarations: [RegisterComponent],
      imports: [FormsModule],
      providers: [
        { provide: AuthService, useValue: authServiceSpy },
        { provide: Router, useValue: routerSpy }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(RegisterComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should initialize with empty fields', () => {
    expect(component.email).toBe('');
    expect(component.role).toBe('');
    expect(component.errorMessage).toBe('');
  });

  it('should navigate to / on successful registration', () => {
    authServiceSpy.register.and.returnValue(of(undefined));
    spyOn(window, 'alert');
    component.email = 'new@test.com';
    component.role = 'ROLE_FORMATEUR';
    component.onSubmit();
    expect(authServiceSpy.register).toHaveBeenCalledWith('new@test.com', 'ROLE_FORMATEUR');
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/']);
  });

  it('should set errorMessage on registration failure', () => {
    authServiceSpy.register.and.returnValue(throwError(() => new Error('Error')));
    component.email = 'new@test.com';
    component.role = 'ROLE_FORMATEUR';
    component.onSubmit();
    expect(component.errorMessage).toBe('Erreur lors de la création.');
  });
});
