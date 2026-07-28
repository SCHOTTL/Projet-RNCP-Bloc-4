import { Component, OnInit, inject } from '@angular/core';
import { Router } from '@angular/router';
import { ConventionsapiService } from '../convetionsapi.service';
import { AuthService } from '../auth.service';
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

@Component({
  standalone: false,
  selector: 'app-dashboard',
  templateUrl: './dashboard.component.html',
  styleUrl: './dashboard.component.scss'
})
export class DashboardComponent implements OnInit {
  private conventionsapiservice = inject(ConventionsapiService);
  private authService = inject(AuthService);
  private router = inject(Router);

  totalConventions: number | null = null;
  totalFormations: number | null = null;
  totalFormateurs: number | null = null;
  totalClients: number | null = null
  isAdmin = false;
  error = '';

  ngOnInit(): void {
   this.displayDashboard() 
  }

  buildChart(seancesParMois: number[]): void {
      const maxValue = Math.max(...seancesParMois);
    new Chart('seancesChart', {
      type: 'bar',
      data: {
        labels: ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'],
        datasets: [{
          label: 'Séances par mois',
          data: seancesParMois,
         backgroundColor: [
      'rgba(255, 99, 132, 0.2)',
      'rgba(255, 159, 64, 0.2)',
      'rgba(255, 205, 86, 0.2)',
      'rgba(75, 192, 192, 0.2)',
      'rgba(54, 162, 235, 0.2)',
      'rgba(153, 102, 255, 0.2)',
      'rgba(201, 203, 207, 0.2)'
    ],
    borderColor: [
      'rgb(255, 99, 132)',
      'rgb(255, 159, 64)',
      'rgb(255, 205, 86)',
      'rgb(75, 192, 192)',
      'rgb(54, 162, 235)',
      'rgb(153, 102, 255)',
      'rgb(201, 203, 207)'
    ],
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        scales: { 
          y: 
          { beginAtZero: true ,
            max: maxValue + 1,
            ticks: {
            stepSize: 1,
            callback: (value) => Number.isInteger(value) ? value : null
          }
          } 
        }
      }
    });
  }
  displayDashboard():void{
    const role = this.authService.getRole();
    this.isAdmin = role === 'ROLE_ADMIN' || role === 'ROLE_SUPER_ADMIN';

    this.conventionsapiservice.getDashboard().subscribe({
      next: (data) => {
        this.buildChart(data.seances_par_mois);
        if (this.isAdmin) {
          this.totalConventions = data.total_conventions;
          this.totalFormations = data.total_formations;
          this.totalFormateurs = data.total_formateurs;
          this.totalClients=data.total_clients;
        } else {
          this.totalConventions = null;
          this.totalFormations = null;
          this.totalFormateurs = null;
          this.totalClients = null;
        }
      },
      error: (err) => this.error = err.message
    });
  }
}