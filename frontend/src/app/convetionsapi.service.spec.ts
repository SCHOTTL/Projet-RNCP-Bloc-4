import { TestBed } from '@angular/core/testing';
import { HttpClientTestingModule, HttpTestingController } from '@angular/common/http/testing';
import {environment} from '../environments/environment'
import { ConventionsapiService } from './convetionsapi.service';

describe('ConventionsapiService', () => {
  let service: ConventionsapiService;
  let httpMock: HttpTestingController;
  const apiUrl = environment.apiUrl;

  beforeEach(() => {
    TestBed.configureTestingModule({
      imports: [HttpClientTestingModule]
    });
    service = TestBed.inject(ConventionsapiService);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });

  it('should call getAllClients with default page 1 when no argument is provided', () => {
    service.getAllClients().subscribe();
    httpMock.expectOne(`${apiUrl}/clients?page=1`).flush([]);
  });

  it('should call getAllClients with the specified page when an argument is provided', () => {
    service.getAllClients(3).subscribe();
    httpMock.expectOne(`${apiUrl}/clients?page=3`).flush([]);
  });

  it('should call getAllFormateurs with default page 1 when no argument is provided', () => {
    service.getAllFormateurs().subscribe();
    httpMock.expectOne(`${apiUrl}/formateurs?page=1`).flush([]);
  });
});
