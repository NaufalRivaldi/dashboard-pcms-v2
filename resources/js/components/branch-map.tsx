import type { LatLngBoundsExpression } from 'leaflet';
import { Icon, latLngBounds } from 'leaflet';
import markerIconRetina from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import 'leaflet/dist/leaflet.css';
import {
    MapContainer,
    Marker,
    Popup,
    TileLayer,
    ZoomControl,
} from 'react-leaflet';
import { useTranslation } from '@/hooks/use-translation';

const INDONESIA: LatLngBoundsExpression = [
    [-11, 95],
    [6, 141],
];

/** Close enough to recognise the neighbourhood of a single branch. */
const MAX_INITIAL_ZOOM = 14;

const icon = new Icon({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIconRetina,
    shadowUrl: markerShadow,
    iconSize: [25, 41],
    iconAnchor: [12, 41],
    popupAnchor: [1, -34],
    shadowSize: [41, 41],
});

export type MapLocation = {
    id: number;
    title: string;
    description: string | null;
    position: [number, number];
};

/** Uses the browser while it loads, so import it only there. */
export default function BranchMap({ locations }: { locations: MapLocation[] }) {
    const { t } = useTranslation();

    return (
        <MapContainer
            bounds={
                locations.length > 0
                    ? latLngBounds(locations.map(({ position }) => position))
                    : INDONESIA
            }
            boundsOptions={{ padding: [48, 48], maxZoom: MAX_INITIAL_ZOOM }}
            zoomControl={false}
            className="size-full"
        >
            <TileLayer
                url="https://tile.openstreetmap.org/{z}/{x}/{y}.png"
                attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                maxZoom={19}
            />
            <ZoomControl
                zoomInTitle={t('Zoom in')}
                zoomOutTitle={t('Zoom out')}
            />
            {locations.map(({ id, title, description, position }) => (
                <Marker
                    key={id}
                    position={position}
                    icon={icon}
                    title={title}
                    alt={title}
                >
                    <Popup>
                        <strong>{title}</strong>
                        {description && (
                            <>
                                <br />
                                {description}
                            </>
                        )}
                    </Popup>
                </Marker>
            ))}
        </MapContainer>
    );
}
