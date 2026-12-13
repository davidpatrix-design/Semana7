import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpClient } from '@angular/common/http';

interface ItemFactura {
  codigo: string;
  descripcion: string;
  cantidad: number;
  precio_unitario: number;
  descuento: number;
  subtotal: number;
}

@Component({
  selector: 'app-factura',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './factura.component.html',
  styleUrls: ['./factura.component.css']
})
export class FacturaComponent implements OnInit {
  private apiUrl = 'http://localhost/semana7/backend/generar_factura.php';

  // Cabecera Empresa (TECNONET) y Factura
  empresa_nombre = 'TECNONET';
  empresa_razon = 'TECNONET SOLUCIONES DIGITALES S.A.';
  empresa_dir = 'Av. Daniel León Borja y Pichincha, Riobamba';
  empresa_tel = '032964810';
  empresa_correo = 'facturacion@tecnonet.com.ec';
  empresa_contab = 'SI';

  ruc_emisor = '0691748291001';
  num_factura = '001-002-000000148';
  fecha_emision = '13/12/2026';
  ambiente = 'PRUEBAS';
  tipo_emision = 'NORMAL';
  estado = 'BORRADOR';

  // Datos del cliente
  cliente_nombre = 'Carlos Mendoza';
  cliente_id = '0604182935';
  cliente_dir = 'Riobamba';
  cliente_tel = '0987654321';
  cliente_correo = 'cmendoza@correo.com';

  // Detalle de productos diferentes
  items: ItemFactura[] = [
    { codigo: 'TN-101', descripcion: 'Router Wi-Fi 6 Dual Band', cantidad: 1, precio_unitario: 120.00, descuento: 10.00, subtotal: 110.00 },
    { codigo: 'TN-204', descripcion: 'Instalación de red estructurada', cantidad: 1, precio_unitario: 45.00, descuento: 0.00, subtotal: 45.00 }
  ];

  // Totales (calculados dinámicamente)
  sub_iva_13 = 0;
  sub_iva_0 = 0;
  sub_sin_imp = 0;
  descuento_tot = 0;
  iva_13 = 0;
  propina = 0;
  valor_total = 0;

  // Forma de pago
  forma_pago = 'Tarjeta de credito';
  valor_pago = 0;
  plazo_pago = '0 dias';

  descargando = false;

  constructor(private http: HttpClient) {}

  ngOnInit(): void {
    this.recalcular();
  }

  agregarItem(): void {
    this.items.push({
      codigo: '',
      descripcion: '',
      cantidad: 1,
      precio_unitario: 0,
      descuento: 0,
      subtotal: 0
    });
    this.recalcular();
  }

  quitarItem(index: number): void {
    if (this.items.length > 1) {
      this.items.splice(index, 1);
      this.recalcular();
    }
  }

  recalcular(): void {
    let sumaSubtotal = 0;
    let sumaDescuento = 0;

    for (const item of this.items) {
      const cant = Number(item.cantidad) || 0;
      const pu = Number(item.precio_unitario) || 0;
      const desc = Number(item.descuento) || 0;
      const sub = Math.max(0, cant * pu - desc);
      item.subtotal = Number(sub.toFixed(2));
      sumaSubtotal += item.subtotal;
      sumaDescuento += desc;
    }

    this.sub_iva_13 = Number(sumaSubtotal.toFixed(2));
    this.sub_iva_0 = 0;
    this.sub_sin_imp = Number(sumaSubtotal.toFixed(2));
    this.descuento_tot = Number(sumaDescuento.toFixed(2));
    this.iva_13 = Number((this.sub_iva_13 * 0.13).toFixed(2));
    this.propina = Number(this.propina) || 0;
    this.valor_total = Number((this.sub_sin_imp + this.iva_13 + this.propina).toFixed(2));
    this.valor_pago = this.valor_total;
  }

  generarPDF(): void {
    this.recalcular();
    this.descargando = true;

    const payload = {
      empresa_nombre: this.empresa_nombre,
      empresa_razon: this.empresa_razon,
      empresa_dir: this.empresa_dir,
      empresa_tel: this.empresa_tel,
      empresa_correo: this.empresa_correo,
      empresa_contab: this.empresa_contab,
      ruc_emisor: this.ruc_emisor,
      num_factura: this.num_factura,
      fecha_emision: this.fecha_emision,
      ambiente: this.ambiente,
      tipo_emision: this.tipo_emision,
      estado: this.estado,
      cliente_nombre: this.cliente_nombre,
      cliente_id: this.cliente_id,
      cliente_dir: this.cliente_dir,
      cliente_tel: this.cliente_tel,
      cliente_correo: this.cliente_correo,
      items: this.items,
      sub_iva_13: this.sub_iva_13,
      sub_iva_0: this.sub_iva_0,
      sub_sin_imp: this.sub_sin_imp,
      descuento_tot: this.descuento_tot,
      iva_13: this.iva_13,
      propina: this.propina,
      valor_total: this.valor_total,
      forma_pago: this.forma_pago,
      valor_pago: this.valor_pago,
      plazo_pago: this.plazo_pago
    };

    this.http.post(this.apiUrl, payload, { responseType: 'blob' }).subscribe({
      next: (blob: Blob) => {
        this.descargando = false;
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `Factura_TECNONET_${this.num_factura}.pdf`;
        a.click();
        window.URL.revokeObjectURL(url);
      },
      error: (err) => {
        this.descargando = false;
        alert('Error al generar el PDF. Revisa que Apache en XAMPP esté encendido y FPDF esté en backend/fpdf/.');
        console.error(err);
      }
    });
  }
}
