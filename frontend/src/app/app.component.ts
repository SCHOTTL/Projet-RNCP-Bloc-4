import { Component, OnInit, inject } from '@angular/core';
import { Router, NavigationEnd, ActivatedRoute } from '@angular/router';
import { filter } from 'rxjs/operators';
import { AuthService } from './auth.service';

@Component({
  standalone: false,
  selector: 'app-root',
  templateUrl: './app.component.html',
  styleUrl: './app.component.scss'
})
export class AppComponent implements OnInit {
  private authservice = inject(AuthService);
  private router = inject(Router);
  private activatedRoute = inject(ActivatedRoute);

  title = 'front';
  showSidebar = false;

  ngOnInit(): void {
    // eslint-disable-next-line @typescript-eslint/no-empty-function
    this.authservice.checkAuth().subscribe({ error: () => {} });


    this.router.events.pipe(
      filter(event => event instanceof NavigationEnd)
    ).subscribe(() => {
      let route = this.activatedRoute;
      while (route.firstChild) route = route.firstChild;
      this.showSidebar = !route.snapshot.data['hideSidebar'];
    });
  }

  logout(): void {
    this.authservice.logout();
  }
}
