<template>
    <main class="main">
   <!-- Breadcrumb -->
        
        <!-- inicio de index -->
        <div class="container-fluid" style="margin-top: 15px;">
    <div class="card">
        <div class="card-header">
           
            <ul class="nav nav-pills mb-3" id="pills-tab" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="pills-home-tab" @click="verPestaña(1); resert_0(1);listarIndex()" data-toggle="pill" href="#pills-home" role="tab" aria-controls="pills-home" aria-selected="true">CUIS / CUFD</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="pills-profile-tab" @click="verPestaña(2); resert_0(2);listar_inicio_v2();" data-toggle="pill" href="#pills-profile" role="tab" aria-controls="pills-profile" aria-selected="false">Sincronización SIAT</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="pills-factura-tab" @click="verPestaña(3); listarTablaSiatConfiguracion()"  data-toggle="pill" href="#pills-factura" role="tab" aria-controls="pills-factura" aria-selected="false">Tipo factura a mostrar</a>
                </li>
                 <li class="nav-item">
                    <a class="nav-link" id="pills-sincro1x1-tab" @click="verPestaña(4);"  data-toggle="pill" href="#pills-sincro1x1" role="tab" aria-controls="pills-sincro1x1" aria-selected="false">Sincronización 1 a 1</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="pills-activar_conti-tab" @click="verPestaña(5); listarTablaSiatConfiguracion()" data-toggle="pill" href="#pills-activar_conti" role="tab" aria-controls="pills-activar_conti" aria-selected="false">Contingencia</a>
                </li>
                 <li class="nav-item">
                    <a class="nav-link" id="pills-facturacion_version-tab" @click="verPestaña(6);listarTablaSiatConfiguracion()"  data-toggle="pill" href="#pills-facturacion_version" role="tab" aria-controls="pills-facturacion_version" aria-selected="false">Versión de facturación</a>
                </li>
                                     
            </ul>
        </div>
        <div class="card-body">           
             <div class="tab-content" id="pills-tabContent">
                    <div class="tab-pane fade show active" id="pills-home" role="tabpanel" aria-labelledby="pills-home-tab" v-if="verPestañaEstado===1">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                
    <span>Configuración administrativa de siat</span>
                                  
</div>


             
                            <div class="card-body">    
                                <div class="row">
                               
                                <div class="form-group col-sm-4">
                                    <button  type="button" class="btn btn-primary btn-sm btn-block"><i class="fa fa-cube" aria-hidden="true" @click="solicitarCuis_all()"></i> Solicitar CUIS Para todos</button>
                                 </div> 
                                 <div class="form-group col-sm-4">
                                    <button  type="button" class="btn btn-info btn-sm btn-block" style="color: white;" @click="solicitarCufd_all()"><i class="fa fa-cubes" aria-hidden="true"></i> Solicitar CUFD Para todos</button>
                                </div>
                               
                                </div>    
                               
                              
                          
                            </div>
                            <!---inserte tabla-->
                                      <div style="overflow-x: auto; width: 100%;">
                                <table class="table table-bordered table-striped table-sm table-responsive" >
                <thead>
                    <tr>
                        <th >Opciones</th>
                        <th class="col-md-1">Sucursal siat</th>                       
                        <th class="col-md-1">Codigo siat</th>
                        <th class="col-md-1">Emisor</th>
                        <th class="col-md-1">Cuis</th>
                        <th class="col-md-4">Cufd</th>
                        <th class="col-md-1">Cuis vigencia</th>
                        <th class="col-md-1">Cufd vigencia</th>
                        <th class="col-md-1">Estado</th> 
                      
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="i in arrayIndex" :key="i.id">
                        <td >   
                        <button type="button" style="color: white;" class="btn btn-primary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
    <i class="fa fa-bars" aria-hidden="true"></i>
  </button>     
  <div class="dropdown-menu">
      <a class="dropdown-item" href="#" @click="solicitarCuis(i.codigo_siat,i.id);"><i style="color: black;" class="fa fa-cube" aria-hidden="true"></i> Solicitar CUIS</a>
    <a  class="dropdown-item" href="#" @click="insertar_cufd(i.codigo_siat,i.cuis,i.id,i.id_emisor,i.cufd);"><i style="color: black;" class="fa fa-cubes" aria-hidden="true"></i> Solicitar CUFD</a>     
    <a  class="dropdown-item" href="#" @click="cerrarOperaciones(i.codigo_siat,i.id,i.cuis,i.id_cufd, i.id_cuis, i.id_emisor);"><i style="color: black;" class="fa fa-refresh" aria-hidden="true"></i> Cierre de operaciones (inhabilita el CUIS y el CUFD)</a>   
  <a  class="dropdown-item" href="#" @click="listarCierreFueraXD(i.codigo_siat,i.id,i.cuis,i.id_cufd, i.id_cuis, i.id_emisor,1);"><i style="color: red;" class="fa fa-hdd-o" aria-hidden="true"></i> Forzar cierre de operaciones (inhabilita el CUIS y el CUFD)</a>   
   <a  class="dropdown-item" href="#" @click="listarCierreFueraXD(i.codigo_siat,i.id,i.cuis,i.id_cufd, i.id_cuis, i.id_emisor,2);"><i style="color: red;" class="fa fa-external-link" aria-hidden="true"></i> Forzar cierre de punto de venta</a>      
</div>                   
                        </td>
                        <td class="col-md-1">{{ i.nombre_suc_siat }}</td>
                        <td class="col-md-1">{{ i.codigo_siat }}</td>
                        <td class="col-md-1">{{ emisor }}</td>
                        <td class="col-md-1">{{ i.cuis }}</td>
                        <td class="col-md-4">{{ i.cufd }}</td>
                        <td class="col-md-1">{{ i.fecha_v_cuis }}</td>
                        <td class="col-md-1">{{ i.fecha_v_cufd }}</td>
                        <td class="col-md-1">
                            <div>
                                <span v-if="i.estado_cuis===null || i.estado_cuis===''" class="badge badge-pill badge-secondary">Cuis vacio</span>
                            <span v-else-if="i.estado_cuis===1" class="badge badge-pill badge-success">Cuis activado</span>
                            <span v-else class="badge badge-pill badge-danger">Cuis desactivado</span>
                            </div>
                           <div>
                            <span v-if="i.estado_cufd===null || i.estado_cufd===''" class="badge badge-pill badge-secondary">Cufd vacio</span>
                            <span v-else-if="i.estado_cufd===1" class="badge badge-pill badge-success">Cufd activado</span>
                            <span v-else class="badge badge-pill badge-danger">Cufd desactivado</span>  
                           </div>
                        </td>                      
                     
                                                  
                       
                    </tr>
                </tbody>
            </table>    
            <nav>
                <ul class="pagination">
                    <li class="page-item" v-if="pagination.current_page > 1">
                        <a class="page-link" href="#" @click.prevent="cambiarPagina(pagination.current_page - 1)">Ant</a>
                    </li>
                    <li class="page-item" v-for="page in pagesNumber" :key="page" :class="[page == isActived ? 'active':'']">
                        <a class="page-link" href="#" @click.prevent="cambiarPagina(page)" v-text="page"></a>
                    </li>
                    <li class="page-item" v-if="pagination.current_page< pagination.last_page">
                        <a class="page-link" href="#" @click.prevent="cambiarPagina(pagination.current_page + 1)">Sig</a>
                    </li>
                </ul>
            </nav>
            <!-----fin de tabla------->
           
                            </div>
           

                          
                        </div>
                        
                    </div>
<!--------------------------------------------------------------------------------------------------------------------------------------------->
<!--------------------------------------------------------------------------------------------------------------------------------------------->                    
<!--------------------------------------------------------------------------------------------------------------------------------------------->
<!--------------------------------------------------------------------------------------------------------------------------------------------->
<!--------------------------------------------------------------------------------------------------------------------------------------------->
                    <div class="tab-pane fade" id="pills-profile" role="tabpanel" aria-labelledby="pills-profile-tab" v-if="verPestañaEstado===2">

                        <div class="card">
                            <div class="card-header">
                                <span>Configuración de sincronización</span>
                            </div>
                            
                            <div class="alert alert-success" v-if="evento_manual_automatico===0" role="alert">
                               <h3><strong>Activación manual</strong></h3> 
                            </div>
                            <div class="alert alert-warning " v-else-if="evento_manual_automatico===1" role="alert">
                                <h3><strong>Activación automatico</strong></h3>
                            </div>
                            <div class="alert alert-danger" v-else role="alert">
                               <h3><strong>Sin activación</strong></h3> 
                            </div>
                            <div class="card-body">
                                <div class="row">
                                <div class="form-group col-sm-1">
                                    <span>Tipo activacion: </span> 
                                </div> 
                                <div class="form-group col-sm-4">
                                     <select  class="form-control"  v-model="selectAutoManual">
                                            <option value="0" disabled selected>Seleccionar...</option>
                                            <option value="1">Manual</option>
                                            <option value="2">Automatico</option>
                                    </select>
                                </div>
                                <div class="form-group col-sm-3">
                                    <button v-if="selectAutoManual==='0'" type="button" class="btn btn-Secondary btn-sm btn-block"><i class="fa fa-star" aria-hidden="true"></i> Activar</button>
                                    <button v-else type="button" @click="activarModo()" class="btn btn-primary btn-sm btn-block"><i class="fa fa-star" aria-hidden="true"></i> Activar</button>
                                 </div> 
                                 <div class="form-group col-sm-3">
                                    <button  v-if="evento_manual_automatico===0" @click="abrirModal('manual'); listar_emisor_v()" type="button" class="btn btn-success btn-sm btn-block" style="color: white;"><i class="fa fa-hand-paper-o" aria-hidden="true"></i> Sincronización manual</button>
                                    <button  v-else-if="evento_manual_automatico===1" @click="abrirModal('auto_v'); listarAuto_sicro();listarDetalleSincro() " type="button" class="btn btn-warning btn-sm btn-block" style="color: white;"><i class="fa fa-simplybuilt" aria-hidden="true"></i> Sincronización automatico</button>
                                </div>   
                                </div>    
                               
                            </div>
                        <div class="row">
                                <div class="form-group col-sm-6">
                                     <button  v-if="evento_manual_automatico===1" @click="ejecutarScheduler()" type="button" class="btn btn-warning btn-sm btn-block" style="color: white;">Probar sincronización</button>
                    
                                </div> 
                        </div>                              
                           
                                <table class="table table-bordered table-striped table-sm table-responsive" :hidden="arrayInicio.length<=0">
                                    <thead>
                                        <tr>
                                        <th>Numero</th>
                                        <th>tipo</th>
                                        <th>Descripción</th>                       
                                        <th>Fecha / hora</th>
                                        <th>Estado</th>                        
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="i in arrayInicio" :key="i.id">
                                            <td>{{i.id}}</td>
                                            <td>{{i.tipo}}</td>
                                            <td>{{i.descripcion}}</td>
                                            <td>{{i.created_at}}</td>
                                            <td>
                                                <span class="badge badge-pill badge-success" v-if="i.estado===1">APROBADA</span>
                                                <span class="badge badge-pill badge-danger" v-else>OBSERVADO!</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>

                        </div>
                    </div>        
                  
<!---------------------------------------------------------------------------------------------------------------------------->
<!--------------------------------------------------------------------------------------------------------------------------------------------->
                    <div class="tab-pane fade" id="pills-factura" role="tabpanel" aria-labelledby="pills-factura-tab" v-if="verPestañaEstado===3">

                        <div class="card">
                            <div class="card-header">
                                <span>Configuración de tamaño de factura</span>
                            </div>
                           <div class="row" style="margin-top: 10px; margin-left: 10px;">
                                <div class="form-group col-sm-2">
                                    <span>Tipo factura: </span> 
                                </div> 
                                <div class="form-group col-sm-3">
                                     <select  class="form-control"  v-model="selectFacturaMostrar">
                                            <option value="0" disabled selected>Seleccionar...</option>
                                            <option value="1">Tipo rollo</option>
                                            <option value="2">Tipo A4</option>
                                            <option value="3">Tipo rollo personalizado</option>
                                    </select>
                                 </div>
                                 <div class="alert alert-primary  col-sm-3" role="alert">
                                    <span v-show="selectFacturaMostrar==='0'">
                                        Debe seleccionar un tipo de factura para mostrar en la vista previa de impresión
                                    </span>
                                <span v-show="selectFacturaMostrar==='1'">
                                        Imprecion normal tipo rollo que muestra toda la información sobre la venta
                                    </span>
                                    <span v-show="selectFacturaMostrar==='2'">
                                        Imprecion normal tipo A4 tamaño carta tiene otro formato que muestra toda la información sobre la venta
                                    </span>
                                    <span v-show="selectFacturaMostrar==='3'">
                                        Imprecion compacta solo muestra lo necesario para la impresión en rollo con un formato personalizado, se recomienda para impresoras térmicas de rollo pequeño 
                                    </span>
                                </div>
                                <div class="form-group col-sm-2">
                                       <button  type="button" class="btn btn-secondary btn-sm btn-block" v-if="selectFacturaMostrar==='0'">Seleccionar</button>
                                 <button  type="button" @click="modificarTablaSiatConfiguracion()" class="btn btn-primary btn-sm btn-block" v-else>Seleccionar</button>
                                </div> 
                                
                            </div>        

                        </div>
                    </div>        
                  
<!---------------------------------------------------------------------------------------------------------------------------->
<!----------------------------------------------------------SINCRO 1A1----------------------------------------------------------------------------------->
                    <div class="tab-pane fade" id="pills-sincro1x1" role="tabpanel" aria-labelledby="pills-sincro1x1-tab" v-if="verPestañaEstado===4">

                        <div class="card">
                            <div class="card-header">
                                <span>Actualizar tabla de sincronización</span>
                            </div>
                             <div style="overflow-x: auto; width: 100%;">
                                <table class="table table-bordered table-striped table-sm table-responsive" >
                <thead>
                    <tr>
                        <th class="col-md-1">Opciones</th>
                        <th class="col-md-11">Descripción</th> 
                      
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(1)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Solicitud Sincronización</td>
                    </tr>
                    <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(2)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Solicitud Sincronización Fecha Hora</td>
                    </tr>
                      <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(3)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar ListaActividades DocumentoSector</td>
                    </tr>
                     <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(4)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar ListaLeyendas Factura</td>
                    </tr>
                     <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(5)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar Lista Mensajes Servicios</td>
                    </tr>
                    <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(6)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar Lista Productos Servicios</td>
                    </tr>
                    <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(7)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar Parametrica Eventos Significativos</td>
                    </tr>
                      <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(8)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar Parametrica Motivo Anulación</td>
                    </tr>
                     <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(9)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar Parametrica Pais Origen</td>
                    </tr>
                    <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(10)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar Parametrica Tipo Documento Identidad</td>
                    </tr>
                      <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(11)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar Parametrica Tipo Documento Sector</td>
                    </tr>
                    <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(12)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar Parametrica Tipo Emisión</td>
                    </tr>
                     <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(13)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar Parametrica Tipo Habitación</td>
                    </tr>
                     <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(14)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar Parametrica Tipo Metodo Pago</td>
                    </tr>
                    <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(15)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar Parametrica Tipo Moneda</td>
                    </tr>
                       <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(16)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar Parametrica Tipos Factura</td>
                    </tr>
                     <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(17)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar Parametrica Tipo PuntoVenta</td>
                    </tr>
                     <tr>
                        <td class="col-md-1"> <button class="btn btn-primary rounded" @click="hacerSicronizacion1x1(18)"><i class="fa fa-list-alt" aria-hidden="true"></i></button></td>
                        <td class="col-md-11">Sincronizar Parametrica Unidad Medida</td>
                    </tr>
                    
                </tbody>
                </table>

                        </div>
                    </div>        
                  </div>

                  <!----------------------------------------------------------CONTINGENCIA----------------------------------------------------------------------------------->
                    <div class="tab-pane fade" id="pills-activar_conti" role="tabpanel" aria-labelledby="pills-activar_conti-tab" v-if="verPestañaEstado===5">

                      <div class="card">
                            <div class="card-header">
                                <span>Contingencia</span>
                            </div>
                           <div class="row" style="margin-top: 10px; margin-left: 10px;">
                                <div class="form-group col-sm-2">
                                    <span>Tipo: </span> 
                                </div> 
                                <div class="form-group col-sm-3">
                                     <select  class="form-control"  v-model="selectContingencia_v3">
                                            <option value="3" disabled selected>Seleccionar...</option>
                                            <option value="2">Automatico</option>
                                            <option value="1">Manual</option>
                                            <option value="0">Desactivado</option>
                                    </select>
                                 </div>
                                 <div class="alert alert-primary  col-sm-3" role="alert">
                                    <span v-show="selectContingencia_v3===0">
                                       Desactivado.
                                    </span>
                                <span v-show="selectContingencia_v3===1">
                                        Configuración modo manual activo, donde se debe activar o desactivar para facturar normal. 
                                    </span>
                                    <span v-show="selectContingencia_v3===2">
                                        La configuración esta en modo automatico las facturas se iran automaticamente por contingencia.
                                    </span>
                                    <span v-show="selectContingencia_v3===3">
                                        Sin selección.
                                    </span>
                                </div>
                                <div class="form-group col-sm-2">
                                       <button  type="button" class="btn btn-secondary btn-sm btn-block" v-if="selectContingencia_v3==='3'">Seleccionar</button>
                                 <button  type="button" @click="modificarContingencia()" class="btn btn-primary btn-sm btn-block" v-else>Seleccionar</button>
                                </div> 
                                
                            </div>        

                        </div>      
                  </div>
                  <!----------------------------------------------------------VERSION DE FACTURACION----------------------------------------------------------------------------------->
                    <div class="tab-pane fade" id="pills-facturacion_version" role="tabpanel" aria-labelledby="pills-facturacion_version-tab" v-if="verPestañaEstado===6">

                      <div class="card">
                            <div class="card-header">
                                <span>Versión</span>
                            </div>
                           <div class="row" style="margin-top: 10px; margin-left: 10px;">
                                <div class="form-group col-sm-2">
                                    <span>Tipo: </span> 
                                </div> 
                                <div class="form-group col-sm-3">
                                     <select  class="form-control"  v-model="selectVersionFacturacion">
                                            <option value="0" disabled selected>Seleccionar...</option>
                                            <option value="2">V2</option>
                                            <option value="3">V3</option>
                                            
                                    </select>
                                 </div>
                                 <div class="alert alert-primary  col-sm-3" role="alert">
                                    <span v-show="selectVersionFacturacion===0">
                                       Desactivado.
                                    </span>
                                
                                    <span v-show="selectVersionFacturacion===2">
                                        FACTURACIÓN VERSION VERSIÓN 2 ACTIVA.
                                    </span>
                                    <span v-show="selectVersionFacturacion===3">
                                       FACTURACIÓN VERSION VERSIÓN 3 ACTIVA.
                                    </span>
                                </div>
                                <div class="form-group col-sm-2">
                                       <button  type="button" class="btn btn-secondary btn-sm btn-block" v-if="selectVersionFacturacion==='0'">Seleccionar</button>
                                 <button  type="button" @click="modificarVersion()" class="btn btn-primary btn-sm btn-block" v-else>Seleccionar</button>
                                </div> 
                                
                            </div>        

                        </div>      
                  </div>

                  
<!---------------------------------------------------------------------------------------------------------------------------->
            </div>            
        </div>
    </div>
</div>
   
 <!--Inicio del modal manual-->
  <transition name="fade">
            <div v-if="showModal" class="modal d-block" tabindex="-1" role="dialog">
                <div class="modal-dialog modal-primary modal-lg modal-dialog-scrollable" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                        <h4 class="modal-title">{{ tituloModal }}</h4>
                        <button type="button" class="close" @click="cerrarModal('manual')">
                            <span>&times;</span>
                        </button>
                        </div>
   <div class="modal-body" style="max-height: 60vh; overflow-y: auto;">                      
                                        
                            <!-- insertar datos -->
                            <div class="container">  
                                <div class="card">
  <div class="card-header">
    Opción 1
  </div>
  <div class="card-body">
    <div class="form-group row" >                                   
                                    <div class="col-md-1">
                                        <label>Emisor: </label>                                     
                                    </div>
                                    <div class="col-md-7">
                                        <select  class="form-control"  v-model="selectEmisor_v">
                                            <option value="0" disabled selected>Seleccionar...</option>
                                            <option v-for="a in arrayListarEmisor_v" :key="a.id"  :value="a.id">
                                                {{ "Emisor: " +a.nombre_emisor+" - Sucursal siat: "+a.nombre_suc_siat+" - Razon social: "+a.razon_social }}
                                            </option>                                     
                                    </select>
                                    </div>
                                    <div class="col-md-3">
                                        <button type="button" v-if="isSubmitting===false" class="btn btn-primary rounded" :disabled="selectEmisor_v==='0'" @click="sinCronizacion()">Sincronizar</button>                        
                                        <button type="button" v-else class="btn btn-secondary rounded">Sincronizar</button>   
                                    </div>       
                                    <div class="col-md-1">
                                          <button class="btn"  :class="puedeHacerOpciones_especiales == 1 ? 'btn-primary' : 'btn-secondary'"  :disabled="puedeHacerOpciones_especiales != 1"
                    @click="puedeHacerOpciones_especiales == 1 && irSucursalSiat()"><i class="fa fa-window-restore"></i></button>  
                                    </div>                                 
                                </div> 
  </div>
</div>  
                               

                                <div class="card">
  <div class="card-header">
    Opción 2
  </div>
  <div class="card-body">
    <button type="button" v-if="isSubmitting===false" class="btn btn-warning btn-lg btn-block" style="color: white;" @click="iniciarAutomatizacion()">Sincronizar todo tipo de punto de venta y sucursal</button>                        
                                        <button type="button" v-else class="btn btn-secondary btn-lg btn-block">Sincronizar todo tipo de punto de venta y sucursal</button>   
                                  
  </div>
</div>  
                           
                            </div>
                  
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary rounded"  @click="cerrarModal('manual')">Cerrar</button>    
                    </div>

                    </div>
                </div>
            </div>
     </transition>                   

        <!--fin del modal-->
        <!--Inicio del modal AUTOMATICO-->
         <transition name="fade">
            <div v-if="showModal_2" class="modal d-block" tabindex="-1" role="dialog">
                <div class="modal-dialog modal-primary modal-lg modal-dialog-scrollable" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                        <h4 class="modal-title">{{ tituloModal }}</h4>
                        <button type="button" class="close" @click="cerrarModal('auto_v')">
                            <span>&times;</span>
                        </button>
                        </div>
   <div class="modal-body" style="max-height: 60vh; overflow-y: auto;">                     
                     
                        <form action="" class="form-horizontal">  
                            <table class="table table-bordered table-striped table-sm table-responsive" >
                <thead>
                    <tr>
                        <th class="col-md-2">Hora de sincronización</th>
                        <th class="col-md-2">Frecuencia para la sincronización</th>
                        <th class="col-md-2">Cantidad de intentos</th>
                        <th class="col-md-3">Intervalo de tiempo para los intentos en minutos:</th> 
                        <th class="col-md-3">Tiempo de espera en segundos:</th>                               
                    </tr>
                </thead>
                <tbody>
                        <tr>
                            <td class="col-md-2"><input  type="time" class="form-control" v-model="hora_a"></td>
                            <td class="col-md-2">
                                <select  class="form-control"  v-model="frecuencia_a">
                                            <option value="0" disabled selected>Seleccionar...</option>
                                            <option value="1">Ejecutar todos los días</option>
                                            <option value="2">Ejecutar el ultimo dia de la semana laboral</option>
                                            <option value="3">Ejecutar el último día del mes</option>
                                            <option value="4">Ejecutar cada trimestre el día 1</option>                                                                                                                          
                                </select>
                            </td>
                            <td class="col-md-2"><input  type="text" class="form-control" v-model="intentos" @keypress="onlyNumbers($event)"></td>
                            <td class="col-md-3"><input  type="text" class="form-control" v-model="intervalo_min" @keypress="onlyNumbers($event)"></td>
                              <td class="col-md-3"><input  type="text" class="form-control" v-model="intervalo_seg" @keypress="onlyNumbers($event)"></td>
                        </tr>
                </tbody>
                </table> 
                <table class="table table-bordered table-striped table-sm table-responsive" >
                <thead>
                    <tr>
                        <th class="col-md-2">Identificador</th>
                        <th class="col-md-4">Descripción</th>
                        <th class="col-md-3">Estado</th>
                        <th class="col-md-3">Prioridad</th>
                    </tr>
                </thead>
                <tbody>
                        <tr v-for="(i, index) in arrayDetalleSincro" :key="index">
                            <td class="col-md-2">{{i.id}}</td>
                            <td class="col-md-4">{{i.descripcion}}</td>
                            <td class="col-md-3">
                                  <select  class="form-control" v-model="i.estado">
                                            <option value=2 disabled selected>Seleccionar...</option>
                                            <option value=1>Activar</option>
                                            <option value=0>Desactivar</option>                                                                                                                                                                     
                                </select>
                            </td>
                            <td class="col-md-3">
                                <select  class="form-control" v-model="i.prioridad">
                                            <option value=0 disabled selected>Seleccionar...</option>
                                            <option value=1>Primero</option>
                                            <option value=2>Segundo</option>
                                            <option value=3>Tercero</option>                                                                                                                                                                     
                                </select>
                            </td>
                           
                        </tr>
                </tbody>
                </table>                       
                          
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary rounded"  @click="cerrarModal('auto_v')">Cerrar</button>       
                        <button type="button" class="btn btn-primary rounded"  @click="cambiarSicronizacion()">Actualizar</button>                
                                          
                    </div>

                    </div>
                </div>
            </div>
         </transition>               

        <!--fin del modal-->
        
    </main>
</template>

<script>
import Swal from "sweetalert2";
import { error401 } from "../../errores";
import VueMultiselect from 'vue-multiselect';
import { data } from "jquery";
//Vue.use(VeeValidate);

export default {
    components: { VueMultiselect},
     //---permisos_R_W_S
     props: ['codventana','idmodulo'],
     idmodulo: {
            type: Number,
            default: 0
        },
        //-------------------
    data() {
        return {
            pagination: {
                total: 0,
                current_page: 0,
                per_page: 0,
                last_page: 0,
                from: 0,
                to: 0,
            },
          offset:3,
            tipoAccion:1,
            tituloModal:'',
       

            arrayIndex:[],
                //---permisos_R_W_S
                puedeEditar:2,
                puedeActivar:2,
                puedeHacerOpciones_especiales:2,
                puedeCrear:2,
                //-----------      
                isSubmitting:false,
                //----cuis---
                emisor:'',              
                codigoSis:'',
                codigodAmb:'',
                nit:'',
                modalidad:'',
                codigoSuc:'',
                codigoPunVen:'',
                token_delegado:'',
                //-----------
                id_estado:'',
 showModal: false,
  showModal_2: false,
//////////////////////sincronizacion////////////////////////////////////////
                evento_manual_automatico:'',
                selectAutoManual:'0',
                arrayListarEmisor_v:[],
                selectEmisor_v:'0',

                codigoPuntoVenta_Modal:'',
                codigo_siat_modal:'',
                cuis_modal:'',

                frecuencia_a:'',
                hora_a:"",
                intentos:0,
                intervalo_min:0,
                intervalo_seg:0,

                arrayInicio:[],

              
                selectVersionFacturacion:'0',

                selectFacturaMostrar:'0',
selectContingencia_v3:'3',
                tipoFactura_2:'0',


                arrayDetalleSincro:[],
               
                arraySelectorPrioridad: [{ id: 0, data: "0" },{ id: 1, data: "0" },{ id: 2, data: "0" },{ id: 3, data: "0" }],

                verPestañaEstado:0,

        };
    },
    watch: {     
        selectEmisor_v: function (newValue) {
                this.codigoSucursal='';
                this.cuis='';
                let selector = this.arrayListarEmisor_v.find(
                    (element) => element.id === newValue,                   
                );
          
               if (selector) {
                   this.codigoPuntoVenta_Modal = selector.codigoPuntoVenta; 
                   this.codigo_siat_modal = selector.codigo_siat;    
                   this.cuis_modal =selector.cuis;                                           
                }          
        },
    },
   

    computed: {
      
        isActived: function () {
            return this.pagination.current_page;
        },

       function () {
            return this.pagination.current_page;
        },

        pagesNumber: function () {
            if (!this.pagination.to) {
                return [];
            }
            var from = this.pagination.current_page - this.offset;
            if (from < 1) {
                from = 1;
            }
            var to = from + this.offset * 2;
            if (to >= this.pagination.last_page) {
                to = this.pagination.last_page;
            }
            var pagesArray = [];
            while (from <= to) {
                pagesArray.push(from);
                from++;
            }
            return pagesArray;
        },
    },

    methods: {
          //-----------------------------------permisos_R_W_S        
    listarPerimsoxyz() {
           
    let me = this;   
        
    var url = '/gestion_permiso_editar_eliminar?win='+me.codventana;
  
    axios.get(url)
        .then(function(response) {
            var respuesta = response.data;
            
            if(respuesta=="root"){
            me.puedeEditar=1; 
            me.puedeActivar=1;
            me.puedeHacerOpciones_especiales=1;
            me.puedeCrear=1; 
            }else{
            me.puedeEditar=respuesta.edit;
            me.puedeActivar=respuesta.activar;
            me.puedeHacerOpciones_especiales=respuesta.especial;
            me.puedeCrear=respuesta.crear;        
            }
           
        })
        .catch(function(error) {
            error401(error);
         
        });
},
//-------------------------------------------------------------- 

    irSucursalSiat(){
    Swal.fire({
  title: "¿Desea crear nueva sucursal siat?",
  text: "¡Al realziar esta acción se cerrar la venta y se abrira la ventana sucursal siat!",
  icon: "warning",
  showCancelButton: true,
  confirmButtonColor: "#3085d6",
  cancelButtonColor: "#d33",
  confirmButtonText: "Cambiar, de ventana!"
}).then((result) => {
  if (result.isConfirmed){
 this.cerrarModal('registrar');
        
            this.$emit('cambiar-ventana', 1502);
  }
});
        },

    resert_0(data){
        let me=this;
        me.listarConfiguracionSiat();
        
        me.pagination.total= 0;
        me.pagination.current_page= 0;   
        me.pagination.per_page= 0;            
        me.pagination.last_page= 0;    
        me.pagination.from= 0;     
        me.pagination.to= 0;   
        me.offset=3; 
if (data===1) {
        
        me.tipoAccion=1;
        me.tituloModal='';
      
        me.arrayIndex=[];
        //---permisos_R_W_S
        me.puedeEditar=2;
        me.puedeActivar=2;
        me.puedeHacerOpciones_especiales=2;
        me.puedeCrear=2;
        //-----------      
        me.isSubmitting=false;
        //----cuis---
        me.emisor='';              
        me.codigoSis='';
        me.codigodAmb='';
       // me.nit='';
        me.modalidad='';
        me.codigoSuc='';
        me.codigoPunVen='';
        me.token_delegado='';
        //-----------
} else {
    if (data===2) {
        me.listarAuto_sicro();
        me.selectAutoManual='0';
        me.arrayListarEmisor_v=[];
        me.selectEmisor_v='0';

    } 
}       
    },

        solicitarCuis(data,id)
            {
                let me=this;    
                const swalWithBootstrapButtons = Swal.mixin({
                customClass: {
                    confirmButton: 'btn btn-success',
                    cancelButton: 'btn btn-danger'
                },
                buttonsStyling: false
                })

                swalWithBootstrapButtons.fire({
                title: '¿Esta seguro de pedir CUIS?',
                text: 'Conforme a normativa vigente el proceso de obtención del CUIS para una sucursal o punto de venta debe realizarse mediante el Sistema Informático de Facturación autorizado.El Código Único de Inicio de Sistemas (CUIS) para el Sistema Informático de Facturación en las modalidades de facturación Electrónica en Línea o Computarizada en Línea tendrá una vigencia de trescientos sesenta y cinco (365) días calendario.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Si, Solicitar',
                cancelButtonText: 'No, Solicitar',
                reverseButtons: true
                }).then((result) => {
                if (result.isConfirmed) {
                    var url='/siat_cuis_cufd/cuis?emisor='+me.emisor+'&codigo_siat='+data+'&nit='+me.nit+'&codigo_ambiente='+me.codigodAmb+'&codigo_sistema='+me.codigoSis+'&modalidad='+me.modalidad+'&token_delegado='+me.token_delegado+"&cuis_end="+3;                        
                    axios.get(url)
                    .then(function (response) {
                        var respuesta = response.data; 
                     
                        if (respuesta.error==null || respuesta.error=="") {
                            me.parseXML(respuesta,1,id);   
                        }else{
                            swalWithBootstrapButtons.fire(
                            ''+respuesta.error,
                            ''+respuesta.message,
                            'error'
                        )
                        }
                      //  me.listarIndex(1);
                    }).catch(function (error) {
                        error401(error);                        
                     
                    });
                    
                    
                } else if (
                    /* Read more about handling dismissals below */
                    result.dismiss === Swal.DismissReason.cancel
                ) {
                    /* swalWithBootstrapButtons.fire(
                    'Cancelado!',
                    'El Registro no fue Activado',
                    'error'
                    ) */
                }
                })               
            },
            
           
             listarCierreFueraXD(data,id,cuis,id_cufd,id_cuis,id_emisor,entrada)
            {
                let me=this;
                let mensaje_1="";
                let mensaje_2="";
                let url="";
                if(entrada===1){
                     mensaje_1 = "CUIS?";
                     mensaje_2 = "solo afectara a la sucursal y no al punto de venta";   
                     url='/siat_cuis_cufd/listarCierreFueraXD?emisor='+me.emisor+'&codigo_siat='+data+'&nit='+me.nit+'&codigo_ambiente='+me.codigodAmb+'&codigo_sistema='+me.codigoSis+'&modalidad='+me.modalidad+'&token_delegado='+me.token_delegado+"&cuis_end="+2+"&id="+id+"&cuis="+cuis;                        
    
                }
                if(entrada===2){ 
                     mensaje_1 = "PUNTO DE VENTA";
                     mensaje_2 = "esta acción solo afectara al punto de venta y no a la sucursal";
                     url='/siat_cuis_cufd/listarCierrePuntoVentaXD?emisor='+me.emisor+'&codigo_siat='+data+'&nit='+me.nit+'&codigo_ambiente='+me.codigodAmb+'&codigo_sistema='+me.codigoSis+'&modalidad='+me.modalidad+'&token_delegado='+me.token_delegado+"&cuis_end="+2+"&id="+id+"&cuis="+cuis;                        
    
                }
            
                Swal.fire({
  title: "Desea cerrar a la fuerza?",
  text: "La operación solo efectuar cuando exite ya el " + mensaje_1 + " y "+mensaje_2,
  icon: "warning",
  showCancelButton: true,
  confirmButtonColor: "#3085d6",
  cancelButtonColor: "#d33",
  confirmButtonText: "SI, forzar!"
}).then((result) => {
  if (result.isConfirmed)
  {
                     axios.get(url)
                    .then(function (response) {
                        const respuesta = response.data; 
                         console.log(respuesta);
                  
                        const tipo= respuesta.tipo;
                        const error = respuesta.error;
                        const message = respuesta.message;
                       
                        if(tipo===1){
                            Swal.fire("Error!",""+error+"&&&"+message,"error",);  
                        } else {
                            Swal.fire("Exito!",""+message,"success",); 
                        }                  
                        
                     
                      //  me.listarIndex(1);
                    }).catch(function (error) {
                        error401(error);                        
                       
                    });
  }
});
            },


            verPestaña(ver){
                this.verPestañaEstado=ver;    
            },    

            cerrarOperaciones(data,id,cuis,id_cufd,id_cuis,id_emisor)
            {
                let me=this;    
                const swalWithBootstrapButtons = Swal.mixin({
                customClass: {
                    confirmButton: 'btn btn-success',
                    cancelButton: 'btn btn-danger'
                },
                buttonsStyling: false
                })

                swalWithBootstrapButtons.fire({
                title: '¿Esta seguro de cerrar operaciones?',
                text: 'Conforme normativa vigente el proceso de cierre de operaciones para el Sistema Informático de Facturación podrá realizarse a través de los Servicios Web disponibles y permite realizar el cierre de operaciones de una sucursal o punto de venta, este proceso inhabilita el CUIS y el CUFD vigente, de manera automática no pudiendo realizar la emisión de Facturas Digitales a partir de ese momento.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Si, Solicitar',
                cancelButtonText: 'No, Solicitar',
                reverseButtons: true
                }).then((result) => {
                if (result.isConfirmed) {
                    var url='/siat_cuis_cufd/cerrarOperaciones?emisor='+me.emisor+'&codigo_siat='+data+'&nit='+me.nit+'&codigo_ambiente='+me.codigodAmb+'&codigo_sistema='+me.codigoSis+'&modalidad='+me.modalidad+'&token_delegado='+me.token_delegado+"&cuis_end="+2+"&id="+id+"&cuis="+cuis;                        
                    axios.get(url)
                    .then(function (response) {
                        var respuesta = response.data; 
                        if (respuesta==="error_1") {
                            Swal.fire("Error!","Debe cerrar todos los puntos de venta en esta sucursal antes de usar esta opcion. Debe ir a Siat/emisor y cerrar el punto de venta que quiere.","error",);    
                        } else {                                             
                          
                           me.parseXML(respuesta,2,id,id_cufd,id_cuis,id_emisor);
                        }
                     
                      //  me.listarIndex(1);
                    }).catch(function (error) {
                        error401(error);                        
                       
                    });
                    
                    
                } else if (
                    /* Read more about handling dismissals below */
                    result.dismiss === Swal.DismissReason.cancel
                ) {
                    /* swalWithBootstrapButtons.fire(
                    'Cancelado!',
                    'El Registro no fue Activado',
                    'error'
                    ) */
                }
                })               
            },

              // Método para parsear el XML y extraer los datos
  parseXML(xmlString,data,id,id_cufd,id_cuis,id_emisor) {
    let me= this;
    const parser = new DOMParser();
    const xmlDoc = parser.parseFromString(xmlString, "text/xml");

   // const respuestaCuis = xmlDoc.getElementsByTagName("RespuestaCuis")[0].childNodes[0];
    const respuestaCuis_2 = xmlDoc.getElementsByTagName("faultstring")[0];
    if (respuestaCuis_2!=undefined) {
        Swal.fire("Error",""+respuestaCuis_2.textContent,"error",);
    }else{
      
        // Recorrer todos los hijos de 'mensajesList' mensajesList
        const trasaccion= xmlDoc.querySelector('transaccion');
        if (trasaccion.textContent==='true') {
         
               
        
         if (data==1) {
            const codigoCuis= xmlDoc.querySelector('codigo');       
            const fechaCuis= xmlDoc.querySelector('fechaVigencia');    
            me.insertarCuis(id, codigoCuis.textContent, fechaCuis.textContent);
         } else {
            if (data===2) {
                            
                me.EliminarCuis(id,id_cuis,id_cufd,id_emisor);
            } else {
                Swal.fire("Error de entrada!","revise la entrada  si es eliminacion o adicion, tipo transacción","warning",);  
            }
         }
           

        } else {
            if (trasaccion.textContent==='false') {
                if (data===1) {
                    const codigoCuis= xmlDoc.querySelector('codigo');       
            const fechaCuis= xmlDoc.querySelector('fechaVigencia');   
        const mensajesList = xmlDoc.querySelector('mensajesList'); 
        let cadena_nombre="";
       Array.from(mensajesList.children).forEach(child => {
        cadena_nombre += `${child.tagName}: ${child.textContent.trim()}\n`;   
               
        });
        Swal.fire("Cuis!",""+cadena_nombre,"warning",);  
                } else {
                    if (data===2) {
                       
                    } else {
                        Swal.fire("Error de entrada!","revise la entrada  si es eliminacion o adicion","warning",);   
                    }
                }
           
            } else {
                Swal.fire("Error!","transacción nula","error",);  
            }            
        }
        
    }   
 
 
  },

  onlyNumbers(event) {
        if (!/^\d$/.test(event.key)) {
            event.preventDefault();
        }
    },

  EliminarCuis(id,id_cuis,id_cufd,id_emisor){
        let me = this;    
                axios.post("/siat_cuis_cufd/eliminar_operaciones_V", {
                id:id,
                id_cuis:id_cuis,
                id_emisor:id_emisor,              
                id_cufd:id_cufd,

                id_modulo: me.idmodulo,
                id_sub_modulo:me.codventana, 
                des:"eliminacion de estados ",             
                
                })
                .then(function (response) {
                 //   me.listarIndexEndPoint(); 
                    let respuesta=response.data; 
                    me.listarIndex();                  
                    if (respuesta.length>0) {
                        Swal.fire("Error!",""+respuesta,"error",);    
                    } else {
                        Swal.fire("Eliminacion","Correctamente","success",);  
                    }
                                                    
                })               
                .catch(function (error) {                
                 error401(error);
            });      
        },

  insertarCuis(id,cuis,fecha){
        let me = this;    
                axios.post("/siat_cuis_cufd/insertar_cuis", {
                id:id,
                cuis:cuis,
                fecha:fecha,
                
                id_modulo: me.idmodulo,
                id_sub_modulo:me.codventana, 
                des:"insercion de cuis",                
                
                })
                .then(function (response) {
                 //   me.listarIndexEndPoint(); 
                    let respuesta=response.data; 
                    me.listarIndex();                  
                    if (respuesta.length>0) {
                        Swal.fire("Error!",""+respuesta,"error",);    
                    } else {
                        Swal.fire("Insercion!","Correctamente","success",);  
                    }
                                                    
                })               
                .catch(function (error) {                
                  error401(error);             
            });      
        },
//---------------------

        cambiarPestana(idPestana) {
            this.pestañaActiva = idPestana;
            // Agrega aquí la lógica adicional que necesites al cambiar la pestaña
        },      
       

        cambiarPagina(page) {
            let me = this;
            me.pagination.current_page = page;
           me.listarIndex(page);
        },
       
        listarConfiguracionSiat()
            {
                let me=this;  
                var url='/siat_cuis_cufd/siat_config';                        
                axios.get(url)
                .then(function(response){
                    var respuesta = response.data; 
                   // me.evento_manual_automatico=respuesta.id_sincro_auto;
                    me.emisor=0;
                me.codigoSis=respuesta.cod_sis;
                me.codigodAmb=respuesta.tipo_ambiente;           
                me.modalidad=respuesta.tipo_modalidad;
                me.token_delegado=respuesta.token_delegado;    
                                                  
                })
                .catch(function(error){
                    error401(error);
                });   
            },

            listarCredencial() {
            let me = this;
            var url = "/config_erp_v2";
            axios.get(url)
                .then(function (response) {
                    var respuesta = response.data;
                  console.log(respuesta);
                 //   me.id_credencial=response.data[0].id;
                 //   me.host=response.data[0].host;                   
                //   me.correo=response.data[0].correo;
                //    me.puerto=response.data[0].puerto;
                //    me.usuario=response.data[0].usuario;
               //     me.contraseña=response.data[0].contraseña;
               //     me.ssl=response.data[0].ssl;               
                    me.nit=response.data[0].nit;
              //      me.nombre_empresa=response.data[0].nom_empresa;
              //      me.celular=response.data[0].nro_celular;
              //      me.validador_variables=response.data[0].factura_dosificacion === null ? 0:response.data[0].factura_dosificacion;
              //      me.actividad_eco=response.data[0].actividad_economica;
              //      me.estado_cambio_moneda=response.data[0].moneda;
                    
              //      me.limite_monto=response.data[0].monto_limite;
              //      me.limite_horas=response.data[0].tiempo_limite;  
              //      me.selectModalApertura=response.data[0].modal_apertura;
                 console.log(me.nit);
                })
                .catch(function (error) {
                    error401(error);
          
                });
        },

        listarIndex(page)
            {
                let me=this;  
                 var url='/siat_cuis_cufd/inicio?page='+page;     
                        
                axios.get(url)
                .then(function(response){
                    var respuesta = response.data;
                    me.pagination = respuesta.pagination;
                    me.arrayIndex = respuesta.index.data;  
                    console.log(me.arrayIndex);                 
                })
                .catch(function(error){
                    error401(error);
                });              
               
            },

        abrirModal(accion, data = []) {
            let me = this;     
         switch (accion) {
              
                case "manual": {
                                  me.showModal = true;
                    me.tipoAccion = 1; 
                    me.tituloModal="Sincronización manual"; 
                    me.classModal.openModal("manual");
                  
                    break;
                }
                case "auto_v": {
                                  me.showModal_2 = true;

                    me.tipoAccion = 1; 
                    me.tituloModal="Sincronización automatica"; 
                    me.classModal.openModal("auto_v");
                  
                    break;
                }
                
                                     
            }
        },

        cerrarModal(accion) {
            let me = this;
            
            if (accion == "manual") {
                me.tipoAccion=1;
              
                me.tituloModal="";
                me.isSubmitting=false;
                        me.showModal = false;
                me.selectEmisor_v="0";
                me.classModal.closeModal(accion);         
            }
            if (accion == "auto_v") {
                me.tipoAccion=1;
                me.tituloModal="";
                        me.showModal_2 = false;
                      me.arrayDetalleSincro=[];  
                me.classModal.closeModal(accion);
            }
        },
        ///////////////////////////////////////////////////////////////////////////////////////////////////////////
        /************************************************SINCRONIZACION*******************************************/
        ///////////////////////////////////////////////////////////////////////////////////////////////////////////

        verificarComunicacion(){
            
        },

        cambiarSicronizacion(){
            let me = this;      
            let contador_1=0;
            let contador_2=0;
            let contador_3=0;   
                me.arrayDetalleSincro.forEach(e => {
                      if (e.prioridad===1) {
                        contador_1++;
                      }
                      if (e.prioridad===2) {
                        contador_2++;
                      }
                      if (e.prioridad===3) {
                        contador_3++;
                      }  
                });
                if (contador_1>=2||contador_1>=2||contador_1>=2) {
                      Swal.fire("Error!","solo puede haber una prioridad por seleccion es decir solo puede haber un primero,segundo y tercero no se puede repetir","error",);  
                    return ;
                    }
                axios.put("/siat_sincronizacion/cambiarConfiguracion", {                      
                    frecuencia_a:me.frecuencia_a,
                    hora_a:me.hora_a,
                    intentos:me.intentos,
                    intervalo_min:me.intervalo_min,                 
                 
                    intervalo_seg:me.intervalo_seg,
                    array:me.arrayDetalleSincro          
                })
                .then(function (response) {
                 //   me.listarIndexEndPoint(); 
                    let respuesta=response.data; 
                    console.log(respuesta);
                         me.cerrarModal('auto_v');           
                    if (respuesta===0) {
                      me.listarAuto_sicro();
                        Swal.fire("Activacion y actualización","Correctamente","success",);                     
                    } else {                                        
                         Swal.fire("Error!"," "+respuesta,"error",);  
                    }
                                                    
                })               
                .catch(function (error) {                
         error401(error);             
            }); 
        },   

              

ejecutarScheduler() {
    let me = this;

    Swal.fire({
        title: 'Ejecutando proceso...',
        text: 'Espere mientras se ejecutan las tareas programadas.',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    axios.get('/siat_sincronizacion/ejecutarScheduler')
        .then(function (response) {
            Swal.close();
            me.listar_inicio_v2()
            // Refrescar la misma página
       
        })
        .catch(function (error) {
            Swal.fire('Error', 'No se pudo ejecutar el proceso.', 'error');
        });
},


        listarDetalleSincro(){
            let me=this;  
                 var url='/siat_sincronizacion/listarDetalleSincro';                        
                axios.get(url)
                .then(function(response){
                    var respuesta = response.data;
                    me.arrayDetalleSincro=respuesta;
                    console.log(respuesta);
                          
                })
                .catch(function(error){
                    error401(error);
                }); 
        },

      async  hacerSicronizacion1x1(data){      
    let me = this;

    Swal.fire({
        title: 'Procesando sincronización',
        text: 'Esperando respuesta del SIAT...',
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    try {
        const response = await axios.put("/siat_sincronizacion/hacerSicronizacion1x1", {
            dato:data
        });

        const respuesta = response.data;
        const tipo = respuesta.tipo;
        const error = respuesta.error;
        const message = respuesta.message;

        console.log(respuesta);

        Swal.close();

        if (tipo === 0) {   

            await Swal.fire(
                'Acción realizada',
                'con éxito.',
                'success'
            );
        } else {
            await Swal.fire(
                ' '+error,
                ' ' + message,
                'error'
            );
        }

    } catch (error) {
        Swal.close();
        error401(error);
    }
},
       

      
        
       
        
        sinCronizacion(){
            let me=this;
            me.isSubmitting=true;
            var url='/siat_sincronizacion/sincronizar_manual_automatico?codigoAmbiente='+me.codigodAmb+'&codigoPuntoVenta='+me.codigoPuntoVenta_Modal+'&codigoSistema='+me.codigoSis+'&codigoSucursal='+me.codigo_siat_modal+'&cuis='+me.cuis_modal+'&nit='+me.nit+'&token_delegado='+me.token_delegado;                        
                axios.get(url)
                .then(function(response){

                    var respuesta = response.data; 
                    console.log(respuesta); 
                    if (respuesta===0) {
                        Swal.fire("Sincronización","Correctamente","success",); 
                        me.crearindex("manual",1,"Punto de venta: "+me.codigoPuntoVenta_Modal);
                    } else {
                    
                        if (respuesta!=null || respuesta!="") {
                            const texto_e = JSON.stringify(respuesta);
                            Swal.fire("Error",texto_e,"error",);
                        } else {
                            Swal.fire(""+respuesta.error,""+respuesta.message,"error",);                    
                        }
                        me.crearindex("manual",2,"Punto de venta: "+me.codigoPuntoVenta_Modal);
                    }      
                    me.cerrarModal('manual');         
             

                })
                .catch(function(error){
                    error401(error);
                  
                }); 
        },
      
        listarAuto_sicro(){
            let me=this;  
                 var url='/siat_sincronizacion/auto_s';                        
                axios.get(url)
                .then(function(response){
                    var respuesta = response.data;
                    me.frecuencia_a=respuesta.frecuencia;
                    me.hora_a=respuesta.hora;
                    me.intentos=respuesta.intentos;
                    me.intervalo_min=respuesta.intervalo_min;
                    me.id_estado=respuesta.activo;
                    me.evento_manual_automatico=respuesta.activo;
                   me.intervalo_seg=respuesta.intervalo_seg;        
                })
                .catch(function(error){
                    error401(error);
                }); 
        },

        listar_emisor_v()
            {
                let me=this;  
                 var url='/siat_sincronizacion/listar_emisor';                        
                axios.get(url)
                .then(function(response){
                    var respuesta = response.data;
                    me.arrayListarEmisor_v=respuesta;              
                })
                .catch(function(error){
                    error401(error);
                });              
            },
      
        activarModo(){
        let me = this;         
                axios.put("/siat_sincronizacion/manual_automatico", {
                    selectAutoManual:me.selectAutoManual,                 
                })
                .then(function (response) {
                 //   me.listarIndexEndPoint(); 
                    let respuesta=response.data;                    
                 me.listarAuto_sicro();
                 me.selectAutoManual='0';  

                    if (respuesta.length>0) {
                        Swal.fire("Error!",""+respuesta,"error",);    
                    } else {
                  
                        me.listarConfiguracionSiat();
                        Swal.fire("Activacion","Correctamente","success",); 
                    }
                                                    
                })               
                .catch(function (error) {                
                   error401(error);               
            });      
        },

        iniciarAutomatizacion(){
            let me=this;  
            me.isSubmitting=true;
                 var url='/siat_sincronizacion/iniciarAutomatizacion';                        
                axios.get(url)
                .then(function(response){
                    var respuesta = response.data;
                    me.isSubmitting=false;
              
                    if (respuesta===0) {
                        Swal.fire("Sincronización","Correctamente","success",); 
                        me.crearindex("manual",1,"todas las sucursales");
                    } else {
                            Swal.fire("Error","Para ver el problema escoger la opcion 1 ","error",);
                            me.crearindex("manual",2,"todas las sucursales");
                    }  
                      me.cerrarModal('manual');         
                })
                .catch(function(error){
                    error401(error);
                });
        },

        listarTablaSiatConfiguracion(){
            let me=this;  
                 var url='/listarTablaSiatConfiguracion';                        
                axios.get(url)
                .then(function(response){
                    var respuesta = response.data;
                    me.selectFacturaMostrar=(respuesta[0].tipo_factura).toString();
                    me.selectContingencia_v3=(respuesta[0].contingencia); 
                    me.selectVersionFacturacion=(respuesta[0].version_facturacion); 
                    
                })
                .catch(function(error){
                    error401(error);
                });
        },

        modificarTablaSiatConfiguracion(){
            let me = this;  
            Swal.fire({
  title: "Desea cambiar el tipo de factura?",
  text: "Solo afecta el cambio de visualización en la tabla de inicio, no afecta en nada el proceso de facturación",
  icon: "warning",
  showCancelButton: true,
  confirmButtonColor: "#3085d6",
  cancelButtonColor: "#d33",
  confirmButtonText: "Si, modificar!"
}).then((result) => {
  if (result.isConfirmed) {
    axios.put("/siat/modificarTablaSiatConfiguracion", {             
                    tipoFactura:parseInt(me.selectFacturaMostrar),                    
                })
                .then(function (response) {
                    me.listarTablaSiatConfiguracion();
                    let respuesta=response.data;   
                    if (respuesta==0) {
                       Swal.fire({
    title: "Actualizado!",
    text: "El tipo de factura fue modificado.",
    icon: "success"
  }); 
                    } else {
                           Swal.fire({
    title: "Error!",
    text: respuesta,
    icon: "error"
  }); 
                    }   
                                 
                })               
                .catch(function (error) {                
               error401(error);              
            });  
  }
  
});       
                
        },


        modificarVersion(){
             let me = this;              
            Swal.fire({
  title: "Desea cambiar el tipo de versión de facturacion?",
  text: "Debe tener cuidado para cambiar la version.",
  icon: "warning",
  showCancelButton: true,
  confirmButtonColor: "#3085d6",
  cancelButtonColor: "#d33",
  confirmButtonText: "Si, modificar!"
}).then((result) => {
  if (result.isConfirmed) {
    axios.put("/siat/modificarVersionFacturacionSiatConfiguracion", {             
                    tipo:parseInt(me.selectVersionFacturacion),                    
                })
                .then(function (response) {
                    me.listarTablaSiatConfiguracion();
                    let respuesta=response.data;   
                    if (respuesta==0) {
                       Swal.fire({
    title: "Actualizado!",
    text: "El cambio de versión de facturación.",
    icon: "success"
  }); 
                    } else {
                           Swal.fire({
    title: "Error!",
    text: respuesta,
    icon: "error"
  }); 
                    }   
                                 
                })               
                .catch(function (error) {                
               error401(error);              
            });  
  }
  
});     
        },

           modificarContingencia(){
            let me = this;  
            
            Swal.fire({
  title: "Desea cambiar el tipo de contingencia?",
  text: "Debe tener cuidado para facturar.",
  icon: "warning",
  showCancelButton: true,
  confirmButtonColor: "#3085d6",
  cancelButtonColor: "#d33",
  confirmButtonText: "Si, modificar!"
}).then((result) => {
  if (result.isConfirmed) {
    axios.put("/siat/modificarContigenciaSiatConfiguracion", {             
                    tipo:parseInt(me.selectContingencia_v3),                    
                })
                .then(function (response) {
                    me.listarTablaSiatConfiguracion();
                    let respuesta=response.data;   
                    if (respuesta==0) {
                       Swal.fire({
    title: "Actualizado!",
    text: "El tipo de factura de contingencia.",
    icon: "success"
  }); 
                    } else {
                           Swal.fire({
    title: "Error!",
    text: respuesta,
    icon: "error"
  }); 
                    }   
                                 
                })               
                .catch(function (error) {                
               error401(error);              
            });  
  }
  
});       
                
        },


        
      

        listar_inicio_v2()
            {
                let me=this;  
                me.arrayInicio=[];
                 var url='/siat_sincronizacion/listarInicio';                        
                axios.get(url)
                .then(function(response){
                    var respuesta = response.data;
                
                    me.arrayInicio=respuesta;              
                })
                .catch(function(error){
                    error401(error);
                });              
            },

        crearindex(tipo,estado,desc){
            let me = this;         
                axios.post("/siat_sincronizacion/parametros", {             
            tipo:tipo,   
            estado:estado,   
            descripcion:desc,                 
                })
                .then(function (response) {
                    me.listar_inicio_v2(); 
                    let respuesta=response.data;              
                                 
                })               
                .catch(function (error) {                
               error401(error);              
            });  
        },
////////////////////////////////////-----------CUFD-------
insertar_cufd(codigo_siat,cuis,id,id_emisor,cufd){
    let me=this;    
    
                const swalWithBootstrapButtons = Swal.mixin({
                customClass: {
                    confirmButton: 'btn btn-success',
                    cancelButton: 'btn btn-danger'
                },
                buttonsStyling: false
                })

                swalWithBootstrapButtons.fire({
                title: '¿Esta seguro de pedir CUFD?',
                text: 'Conforme a normativa vigente el proceso de obtención del Código Único de Facturación Diaria (CUFD) para el Sistema Informático de Facturación autorizado debe realizarse diariamente. Este código habilita el sistema del Sujeto Pasivo para la emisión de Facturas Digitales durante un periodo de vigencia de 24 horas.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Si, Solicitar',
                cancelButtonText: 'No, Solicitar',
                reverseButtons: true
                }).then((result) => {
                if (result.isConfirmed) {
            
               axios.post("/siat_cuis_cufd/insertar_cufd", {             
                    punto_venta:me.emisor,   
                    codigo_siat:codigo_siat,   
                    codigo_ambiente:me.codigodAmb,
                    codigo_sistema:me.codigoSis, 
                    modalidad:me.modalidad, 
                    token_delegado:me.token_delegado, 
                    endpoint:3, 
                    cuis:cuis,
                    nit:me.nit,
                    id:id,
                    id_emisor:id_emisor,   
                    cufd:cufd,               
                })
                    .then(function (response) {
                        var respuesta = response.data;  
                  console.log(respuesta);
                        if (respuesta===0) {
                            Swal.fire("CUFD","Consulta exitosa","success",); 
                        } else {
                            Swal.fire("Error",""+respuesta,"error",);  
                        } 
                      me.listarIndex(1);
                    }).catch(function (error) {
                       error401(error);  
                    });
                    
                    
                } else if (
                    /* Read more about handling dismissals below */
                    result.dismiss === Swal.DismissReason.cancel
                ) {
                    
                }
                }); 
        },

        solicitarCufd_all(){
            let me = this;  
            const swalWithBootstrapButtons = Swal.mixin({
                customClass: {
                    confirmButton: 'btn btn-success',
                    cancelButton: 'btn btn-danger'
                },
                buttonsStyling: false
                })

                swalWithBootstrapButtons.fire({
                title: '¿Esta seguro de pedir CUFD para todas las punto de venta?',
                text: 'Conforme a normativa vigente el proceso de obtención del Código Único de Facturación Diaria (CUFD) para el Sistema Informático de Facturación autorizado debe realizarse diariamente. Este código habilita el sistema del Sujeto Pasivo para la emisión de Facturas Digitales durante un periodo de vigencia de 24 horas.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Si, Solicitar',
                cancelButtonText: 'No, Solicitar',
                reverseButtons: true
                }).then((result) => {
                if (result.isConfirmed) {
                    axios.post("/siat_cuis_cufd/perdirCufd_all", {            
                            
                        })
                        .then(function (response) {
                            me.listarIndex(); 
                            let respuesta=response.data; 
                        
                            if (respuesta===0) {
                                Swal.fire("CUFD","Consulta exitosa","success",); 
                            } else {
                                Swal.fire("Error",respuesta+" La lista no se solicito todo","error",);  
                            }           
                                         
                        })               
                        .catch(function (error) {                
                                 
                    }); 
                    
                    
                } else if (
                    /* Read more about handling dismissals below */
                    result.dismiss === Swal.DismissReason.cancel
                ) {
                    
                }
                });       

               
        },


        solicitarCuis_all(){
            let me = this;  
            Swal.fire("Error","Esta acción solo puede ser realizada manualmente y uno por uno sucursal y sus respectivos puntos de venta, ya que es una acción que se hace cada año","warning",);  
        },
////////////////////--------------------------------------

        selectAll: function (event) {
            setTimeout(function () {
                event.target.select();
            }, 0);
        },
    },

    mounted() {
        this.classModal = new _pl.Modals();
        //-------permiso E_W_S-----
        this.listarPerimsoxyz();
        this.listarIndex();
        //-------------------------
        this.listarConfiguracionSiat();
        this.listarCredencial();
        this.classModal.addModal("manual");
        this.classModal.addModal("auto_v");
        this.listarAuto_sicro();
        this.listarDetalleSincro();
    
    },
};
</script>
<style scoped>
.error {
    color: red;
    font-size: 10px;
}
</style>
<style scoped>
.modal {
  transition: opacity 0.5s ease;
}

.fade-enter-active, .fade-leave-active {
  transition: opacity 0.5s ease;
}

.fade-enter, .fade-leave-to /* .fade-leave-active en versiones de Vue < 2.1.8 */ {
  opacity: 0;
}
</style>