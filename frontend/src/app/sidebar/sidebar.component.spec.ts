import { ComponentFixture, TestBed } from '@angular/core/testing';
import { SidebarComponent } from './sidebar.component';
import { AuthService } from '../auth.service';
import { NO_ERRORS_SCHEMA } from '@angular/core';

describe('SidebarComponent', () => {
  let component: SidebarComponent;
  let fixture: ComponentFixture<SidebarComponent>;
  let authServiceSpy: jasmine.SpyObj<AuthService>;

  async function setup(role: string | null) {
    authServiceSpy = jasmine.createSpyObj('AuthService', ['logout', 'getRole', 'isLoggedIn']);
    authServiceSpy.getRole.and.returnValue(role);

    await TestBed.configureTestingModule({
      declarations: [SidebarComponent],
      providers: [
        { provide: AuthService, useValue: authServiceSpy }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(SidebarComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  }

  function getLinkHrefs(): (string | null)[] {
    return Array.from<Element>(fixture.nativeElement.querySelectorAll('a[routerLink]'))
      .map((a) => a.getAttribute('routerLink'));
  }

  it('should create', async () => {
    await setup('ROLE_ADMIN');
    expect(component).toBeTruthy();
  });

  it('should call authService.logout when logout() is called', async () => {
    await setup('ROLE_ADMIN');
    component.logout();
    expect(authServiceSpy.logout).toHaveBeenCalled();
  });

  it('should expose role from authService', async () => {
    await setup('ROLE_ADMIN');
    expect(component.role).toBe('ROLE_ADMIN');
  });

  describe('ROLE_FORMATEUR', () => {
    beforeEach(async () => setup('ROLE_FORMATEUR'));

    it('should show formations and séances links', () => {
      const hrefs = getLinkHrefs();
      expect(hrefs).toContain('/formations');
      expect(hrefs).toContain('/seances');
    });

    it('should hide formateurs, clients, conventions, participants links', () => {
      const hrefs = getLinkHrefs();
      expect(hrefs).not.toContain('/formateurs');
      expect(hrefs).not.toContain('/clients');
      expect(hrefs).not.toContain('/conventions');
      expect(hrefs).not.toContain('/participants');
    });

    it('should hide users link', () => {
      const hrefs = getLinkHrefs();
      expect(hrefs).not.toContain('/users');
    });
  });

  describe('ROLE_ADMIN', () => {
    beforeEach(async () => setup('ROLE_ADMIN'));

    it('should show formations, formateurs, séances, clients, conventions, participants links', () => {
      const hrefs = getLinkHrefs();
      expect(hrefs).toContain('/formations');
      expect(hrefs).toContain('/formateurs');
      expect(hrefs).toContain('/seances');
      expect(hrefs).toContain('/clients');
      expect(hrefs).toContain('/conventions');
      expect(hrefs).toContain('/participants');
    });

    it('should hide users link', () => {
      const hrefs = getLinkHrefs();
      expect(hrefs).not.toContain('/users');
    });
  });

  describe('ROLE_SUPER_ADMIN', () => {
    beforeEach(async () => setup('ROLE_SUPER_ADMIN'));

    it('should show all navigation links including users', () => {
      const hrefs = getLinkHrefs();
      expect(hrefs).toContain('/formations');
      expect(hrefs).toContain('/formateurs');
      expect(hrefs).toContain('/seances');
      expect(hrefs).toContain('/clients');
      expect(hrefs).toContain('/conventions');
      expect(hrefs).toContain('/participants');
      expect(hrefs).toContain('/users');
    });
  });
});
