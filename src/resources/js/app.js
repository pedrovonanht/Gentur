import "./bootstrap";
import Alpine from "alpinejs";
import crudPage from "./crud-page";
import filterMenu from "./filter-menu";
import swipeRow from "./swipe-row";

window.Alpine = Alpine;
Alpine.data("crudPage", crudPage);
Alpine.data("filterMenu", filterMenu);
Alpine.data("swipeRow", swipeRow);
Alpine.start();
