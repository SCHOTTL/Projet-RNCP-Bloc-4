/* eslint-disable @typescript-eslint/no-explicit-any */
import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import {environment} from '../environments/environment'

@Injectable({
  providedIn: 'root'
})
export class ConventionsapiService {
  private apiUrl = environment.apiUrl
  private http = inject(HttpClient);

  getAllClients(page = 1): Observable<any> {
    return this.http.get<any>(`${this.apiUrl}/clients?page=${page}`);
  }
  getClientById(id: number): Observable<any> {
    return this.http.get<any>(`${this.apiUrl}/clients/${id}`)
  }
  addClient(newClientData: Record<string, unknown>): Observable<any> {
    return this.http.post<any>(`${this.apiUrl}/clients`, newClientData)
  }
  deleteClient(id: number): Observable<any> {
    return this.http.delete<any>(`${this.apiUrl}/clients/${id}`)
  }
  updateCLient(id: number, updatedClientData: Record<string, unknown>): Observable<any> {
    return this.http.put<any>(`${this.apiUrl}/clients/${id}`, updatedClientData)
  }
  getAllFormateurs(page = 1): Observable<any> {
    return this.http.get<any>(`${this.apiUrl}/formateurs?page=${page}`);
  }
  getFormateurById(id: number): Observable<any> {
    return this.http.get<any>(`${this.apiUrl}/formateurs/${id}`)
  }
  deleteFormateur(id: number): Observable<any> {
    return this.http.delete<any>(`${this.apiUrl}/formateurs/${id}`)
  }
  addFormateur(formData: FormData): Observable<any> {
    return this.http.post<any>(`${this.apiUrl}/formateurs`, formData)
  }
  updateFormateur(id: number, formData: FormData): Observable<any> {
    return this.http.post<any>(`${this.apiUrl}/formateurs/${id}`, formData)
  }
  getAllFormations(page = 1): Observable<any> {
    return this.http.get<any>(`${this.apiUrl}/formations?page=${page}`)
  }
  deleteFormation(id: number): Observable<any> {
    return this.http.delete<any>(`${this.apiUrl}/formations/${id}`)
  }
  getFormationById(id: number): Observable<any> {
    return this.http.get<any>(`${this.apiUrl}/formations/${id}`)
  }
  addFormation(formData: FormData): Observable<any> {
    return this.http.post<any>(`${this.apiUrl}/formations`, formData)
  }
  updateFormation(id: number, formData: FormData): Observable<any> {
    return this.http.post<any>(`${this.apiUrl}/formations/${id}`, formData)
  }
  getAllParticipants(page = 1): Observable<any> {
    return this.http.get(`${this.apiUrl}/participants?page=${page}`)
  }
  deleteParticipant(id: number): Observable<any> {
    return this.http.delete(`${this.apiUrl}/participants/${id}`)
  }
  getParticipantById(id: number): Observable<any> {
    return this.http.get(`${this.apiUrl}/participants/${id}`)
  }
  getAllSeances(): Observable<any> {
    return this.http.get(`${this.apiUrl}/seances`)
  }
  getAllConventions(page = 1): Observable<any> {
    return this.http.get(`${this.apiUrl}/conventions?page=${page}`)
  }
  getConventionById(id: number): Observable<any> {
    return this.http.get(`${this.apiUrl}/conventions/${id}`)
  }
  deleteConvention(id: number): Observable<any> {
    return this.http.delete(`${this.apiUrl}/conventions/${id}`)
  }
  addConvention(conventionData: Record<string, unknown>): Observable<any> {
    return this.http.post<any>(`${this.apiUrl}/conventions`, conventionData, {
      headers: { 'Content-Type': 'application/json' }
    });
  }
  getAllusers(page = 1): Observable<any> {
    return this.http.get(`${this.apiUrl}/users?page=${page}`)
  }
  deleteUser(id: number): Observable<any> {
    return this.http.delete(`${this.apiUrl}/users/${id}`)
  }
  updateUserRole(id: number, role: string): Observable<any> {
    return this.http.put(`${this.apiUrl}/users/${id}/role`, { role });
  }
  getDashboard(): Observable<any> {
    return this.http.get<any>(`${this.apiUrl}/dashboard`);
  }
}

