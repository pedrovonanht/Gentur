import "./bootstrap";
import Alpine from "alpinejs";
import crudPage from "./crud-page";

window.Alpine = Alpine;
Alpine.data("crudPage", crudPage);
Alpine.start();
