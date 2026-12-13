import { Component } from '@angular/core';
import { FacturaComponent } from './components/factura/factura.component';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [FacturaComponent],
  template: `<app-factura></app-factura>`
})
export class AppComponent {}
